<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\WithSpan\Fixture;

use OpenTelemetry\API\Instrumentation\SpanAttribute;

final class Secret
{
    /** Not part of the object, so never recorded */
    #[SpanAttribute]
    public static string $shared = 'shared';

    /** @param list<string> $tags */
    public function __construct(
        #[SpanAttribute('label')]
        private readonly string $name,
        #[SpanAttribute]
        private readonly array $tags,
    ) {
    }
}
