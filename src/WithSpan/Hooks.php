<?php

declare(strict_types=1);

namespace Mammatus\OpenTelemetry\WithSpan;

use OpenTelemetry\API\Instrumentation\SpanAttribute;
use OpenTelemetry\API\Instrumentation\WithSpan;
use OpenTelemetry\API\Instrumentation\WithSpanHandler;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use Throwable;

use function array_key_exists;
use function class_exists;
use function extension_loaded;
use function function_exists;
use function get_debug_type;
use function get_object_vars;
use function is_object;
use function is_scalar;
use function method_exists;
use function OpenTelemetry\Instrumentation\hook;
use function sprintf;

/**
 * Registers {@see WithSpanHandler} via ext-opentelemetry {@see hook()} for methods
 * annotated with {@see WithSpan}, without using attr_hooks (avoids zend_mm_heap
 * corruption in the extension's attribute observer under React fibers).
 *
 * @see https://github.com/open-telemetry/opentelemetry-php-instrumentation/pull/313
 * @see ../../etc/adr/001-fiber-context-and-withspan.md
 */
final class Hooks
{
    /** Objects nested deeper than this fall back to the rules for unmarked objects, which also ends reference cycles */
    private const int MAX_DEPTH = 3;

    /** @var array<class-string, array<string, true>> */
    private static array $registered = [];

    /**
     * Reflected once per class, because attributes are flattened on every hooked call
     *
     * @var array<class-string, array<string, ReflectionProperty>>
     */
    private static array $markedProperties = [];

    /**
     * @param class-string $class
     *
     * @phpstan-ignore shipmonk.deadMethod
     */
    public static function registerClass(string $class): void
    {
        if (! self::hooksAvailable() || ! class_exists($class)) {
            return;
        }

        foreach (new ReflectionClass($class)->getMethods() as $method) {
            if ($method->getDeclaringClass()->getName() !== $class || $method->getAttributes(WithSpan::class) === []) {
                continue;
            }

            self::registerMethod($class, $method);
        }
    }

    /** @param class-string $class */
    private static function registerMethod(string $class, ReflectionMethod $method): void
    {
        $methodName = $method->getName();
        if (self::$registered[$class][$methodName] ?? false) {
            return;
        }

        self::$registered[$class][$methodName] = true;

        $spanAttributeParams = [];
        foreach ($method->getParameters() as $index => $parameter) {
            $name = self::attributeName($parameter);
            if ($name === null) {
                continue;
            }

            $spanAttributeParams[$index] = $name;
        }

        hook(
            $class,
            $methodName,
            /** @phpstan-ignore ergebnis.noParameterWithNullableTypeDeclaration,ergebnis.noParameterWithNullableTypeDeclaration */
            static function (mixed $object, array $params, string $className, string $function, string|null $filename, int|null $lineno) use ($spanAttributeParams): void {
                $attributes = [];
                foreach ($spanAttributeParams as $index => $name) {
                    try {
                        foreach (self::flattenAttribute($name, $params[$index] ?? null, 0) as $key => $value) {
                            $attributes[$key] = $value;
                        }
                    } catch (Throwable) {
                        // [ext-opentelemetry](https://github.com/open-telemetry/opentelemetry-php-instrumentation) swallows this and
                        // still runs the post hook, so start the span without this parameter's attributes, or
                        // {@see WithSpanHandler::post()} detaches and ends the caller's span instead
                    }
                }

                WithSpanHandler::pre($object, $params, $className, $function, $filename, $lineno, [], $attributes);
            },
            static function (mixed $object, array $params, mixed $returnValue, mixed $exception): void {
                // Fiber teardown passes GracefulExit/UnwindExit (not Throwable); do not typehint
                // ?Throwable or the post hook is skipped and spans never export.
                WithSpanHandler::post(
                    $object,
                    $params,
                    $returnValue,
                    $exception instanceof Throwable ? $exception : null,
                );
            },
        );
    }

    /** @return array<string, scalar|null> */
    private static function flattenAttribute(string $name, mixed $value, int $depth): array
    {
        if (is_scalar($value) || $value === null) {
            return [$name => $value];
        }

        if (is_object($value)) {
            $properties = $depth < self::MAX_DEPTH ? self::markedProperties($value::class) : [];
            if ($properties !== []) {
                $attributes = [];
                foreach ($properties as $segment => $property) {
                    if (! $property->isInitialized($value)) {
                        continue;
                    }

                    $attributes += self::flattenAttribute($name . '.' . $segment, $property->getValue($value), $depth + 1);
                }

                return $attributes;
            }

            $vars = get_object_vars($value);
            if (
                array_key_exists('type', $vars)
                && array_key_exists('file', $vars)
                && (is_scalar($vars['type']) || $vars['type'] === null)
                && (is_scalar($vars['file']) || $vars['file'] === null)
            ) {
                return [
                    $name . '.type' => $vars['type'],
                    $name . '.file' => $vars['file'],
                ];
            }

            if (method_exists($value, '__toString')) {
                return [$name => (string) $value];
            }

            return [$name => $value::class];
        }

        return [$name => sprintf('[%s]', get_debug_type($value))];
    }

    /**
     * Non-static properties carrying {@see SpanAttribute}, keyed by attribute name. Private properties
     * of parent classes are left out, as {@see ReflectionClass::getProperties()} leaves them out.
     *
     * @param class-string $class
     *
     * @return array<string, ReflectionProperty>
     */
    private static function markedProperties(string $class): array
    {
        if (! array_key_exists($class, self::$markedProperties)) {
            // Not cached until complete, so a class whose reflection throws keeps throwing instead of caching a partial list
            $properties = [];
            foreach (new ReflectionClass($class)->getProperties() as $property) {
                $name = self::attributeName($property);
                if ($name === null || $property->isStatic()) {
                    continue;
                }

                $properties[$name] = $property;
            }

            self::$markedProperties[$class] = $properties;
        }

        return self::$markedProperties[$class];
    }

    /** The `name` given to {@see SpanAttribute}, else the reflector's own name, or null when it isn't marked */
    private static function attributeName(ReflectionParameter|ReflectionProperty $reflector): string|null
    {
        $attributes = $reflector->getAttributes(SpanAttribute::class);

        return $attributes === [] ? null : ($attributes[0]->newInstance()->name ?? $reflector->getName());
    }

    private static function hooksAvailable(): bool
    {
        // @codeCoverageIgnoreStart
        return extension_loaded('opentelemetry') && function_exists('OpenTelemetry\Instrumentation\hook');
        // @codeCoverageIgnoreEnd
    }
}
