<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;
use RuntimeException;

final class Unreadable
{
    #[SpanAttribute]
    public string $value {
        get => throw new RuntimeException('unreadable');
    }
}
