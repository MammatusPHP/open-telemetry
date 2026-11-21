<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\Composer;

use Composer\Autoload\ClassLoader;
use Roave\BetterReflection\BetterReflection;
use Roave\BetterReflection\Reflection\ReflectionClass;
use Roave\BetterReflection\Reflector\DefaultReflector;
use Roave\BetterReflection\SourceLocator\Type\ComposerSourceLocator;

use function dirname;

use const DIRECTORY_SEPARATOR;

trait ReflectsClasses
{
    /**
     * BetterReflection's default AutoloadSourceLocator restores the file stream wrapper,
     * which disables Infection's include interceptor, so locate classes through Composer instead.
     *
     * @param class-string $class
     */
    private static function reflectClass(string $class): ReflectionClass
    {
        return new DefaultReflector(new ComposerSourceLocator(
            ClassLoader::getRegisteredLoaders()[dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'vendor'],
            new BetterReflection()->astLocator(),
        ))->reflectClass($class);
    }
}
