<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;
use OpenTelemetry\API\Instrumentation\WithSpan;
use RuntimeException;

/** @phpstan-ignore ergebnis.final */
class Greeter
{
    public function withoutSpan(string $name): string
    {
        return $name;
    }

    #[WithSpan]
    public function hello(
        #[SpanAttribute]
        string $name,
    ): string {
        return 'hello-' . $name;
    }

    #[WithSpan]
    public function withRenamed(
        #[SpanAttribute('github.event')]
        string $event,
    ): string {
        return $event;
    }

    #[WithSpan]
    public function withPayload(
        #[SpanAttribute]
        Payload $payload,
    ): string {
        return $payload->type . '/' . $payload->file;
    }

    #[WithSpan]
    public function withNamed(
        #[SpanAttribute]
        Named $named,
    ): string {
        return (string) $named;
    }

    #[WithSpan]
    public function withPlain(
        #[SpanAttribute]
        Plain $plain,
    ): string {
        return $plain::class;
    }

    /** @param list<string> $items */
    #[WithSpan]
    public function withList(
        #[SpanAttribute]
        array $items,
    ): string {
        return 'list';
    }

    #[WithSpan]
    public function mixedParams(
        string $ignored,
        #[SpanAttribute]
        string $name,
    ): string {
        return $ignored . '-' . $name;
    }

    #[WithSpan]
    public function withObject(
        #[SpanAttribute]
        object $object,
    ): string {
        return $object::class;
    }

    #[WithSpan]
    public function withObjectAndName(
        #[SpanAttribute]
        object $object,
        #[SpanAttribute]
        string $name,
    ): string {
        return $name . '-' . $object::class;
    }

    #[WithSpan]
    public function fail(): never
    {
        throw new RuntimeException('nope');
    }
}
