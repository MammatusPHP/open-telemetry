<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\Composer;

use Mammatus\OpenTelemetry\Composer\Item;
use PHPUnit\Framework\Attributes\Test;
use WyriHaximus\AsyncTestUtilities\AsyncTestCase;

final class ItemTest extends AsyncTestCase
{
    #[Test]
    public function jsonSerialize(): void
    {
        $item = new Item('vendor/react/async/src/functions.php');

        self::assertSame('vendor/react/async/src/functions.php', $item->path);
        self::assertSame(['path' => 'vendor/react/async/src/functions.php'], $item->jsonSerialize());
    }
}
