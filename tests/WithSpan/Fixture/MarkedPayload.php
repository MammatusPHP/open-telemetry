<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;
use Stringable;

/** Has the public `type` and `file` of {@see Payload} and is Stringable like {@see Named}, but marks a property */
final readonly class MarkedPayload implements Stringable
{
    public function __construct(
        public string $type,
        public string $file,
        #[SpanAttribute]
        public string $id,
    ) {
    }

    public function __toString(): string
    {
        return $this->type . '/' . $this->file;
    }
}
