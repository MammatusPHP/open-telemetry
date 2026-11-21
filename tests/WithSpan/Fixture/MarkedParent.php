<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;

abstract class MarkedParent
{
    #[SpanAttribute]
    protected string $kind = 'parent';

    #[SpanAttribute]
    private string $secret = 'hidden';
}
