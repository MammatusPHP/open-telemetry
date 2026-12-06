<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\WithSpan;

/** Shares a method name with {@see Greeter} so registrations must be tracked per class */
final class OtherGreeter
{
    #[WithSpan]
    public function hello(string $name): string
    {
        return 'other-' . $name;
    }
}
