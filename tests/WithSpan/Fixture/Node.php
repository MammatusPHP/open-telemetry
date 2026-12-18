<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;

/** References itself, so following its marked properties never ends on its own */
final readonly class Node
{
    #[SpanAttribute]
    public Node $next;

    public function __construct(
        #[SpanAttribute]
        public string $name,
    ) {
        $this->next = $this;
    }
}
