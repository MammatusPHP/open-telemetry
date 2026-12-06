<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\WithSpan;

/** Reserved for the idempotency test because ext-opentelemetry ignores hooks added after a method's first call */
final class RegisteredTwice
{
    #[WithSpan]
    public function hello(): string
    {
        return 'hello';
    }
}
