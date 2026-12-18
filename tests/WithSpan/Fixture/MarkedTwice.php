<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;

/** `$first` is found before reflecting `$repeated` throws, as {@see SpanAttribute} isn't repeatable */
final readonly class MarkedTwice
{
    public function __construct(
        #[SpanAttribute]
        public string $first,
        #[SpanAttribute]
        #[SpanAttribute] // @phpstan-ignore attribute.nonRepeatable
        public string $repeated,
    ) {
    }
}
