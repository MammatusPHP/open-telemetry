<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;

/** @phpstan-ignore ergebnis.noExtends */
final class MarkedChild extends MarkedParent
{
    public function __construct(
        #[SpanAttribute]
        public readonly string $own,
    ) {
    }
}
