<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;

final readonly class Message
{
    /** @param array<string, string> $data */
    public function __construct(
        #[SpanAttribute]
        public string $event,
        #[SpanAttribute]
        public int $attempt,
        public array $data,
    ) {
    }
}
