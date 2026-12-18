<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;

final readonly class Pending
{
    /** Uninitialized on purpose, and declared before `$id` so it's skipped before an initialized property */
    #[SpanAttribute]
    private string $state; // @phpstan-ignore property.uninitializedReadonly

    public function __construct(
        #[SpanAttribute]
        public string $id,
    ) {
    }
}
