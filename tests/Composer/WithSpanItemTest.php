<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\Composer;

use Mammatus\OpenTelemetry\Composer\WithSpanItem;
use PHPUnit\Framework\Attributes\Test;
use stdClass;
use WyriHaximus\AsyncTestUtilities\AsyncTestCase;

final class WithSpanItemTest extends AsyncTestCase
{
    #[Test]
    public function createsItem(): void
    {
        $item = new WithSpanItem(stdClass::class);

        self::assertSame(stdClass::class, $item->class);
    }

    #[Test]
    public function jsonSerialize(): void
    {
        $item = new WithSpanItem(stdClass::class);

        self::assertSame(
            ['class' => stdClass::class],
            $item->jsonSerialize(),
        );
    }
}
