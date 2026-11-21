<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;

final readonly class Envelope
{
    public function __construct(
        #[SpanAttribute]
        public Message $message,
    ) {
    }
}
