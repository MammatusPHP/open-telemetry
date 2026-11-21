<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\Composer;

use Mammatus\OpenTelemetry\Composer\Collector;
use Mammatus\OpenTelemetry\Composer\Item;
use PHPUnit\Framework\Attributes\Test;
use React\Async\FiberMap;
use Roave\BetterReflection\Reflection\ReflectionClass;
use WyriHaximus\AsyncTestUtilities\AsyncTestCase;

use function dirname;
use function iterator_to_array;
use function realpath;

final class CollectorTest extends AsyncTestCase
{
    use ReflectsClasses;

    #[Test]
    public function collectFindsFunctionsFile(): void
    {
        $reflection = self::reflectClass(
            /** @phpstan-ignore classConstant.internalClass */
            FiberMap::class,
        );
        $items = iterator_to_array(new Collector()->collect($reflection), false);

        self::assertCount(1, $items);
        self::assertInstanceOf(Item::class, $items[0]);
        // Relative to the project root, so the committed generative plugin cache works on any machine
        self::assertSame(
            realpath(dirname(__DIR__, 2) . '/vendor/react/async/src/functions.php'),
            realpath(dirname(__DIR__, 2) . '/' . $items[0]->path),
        );
    }

    #[Test]
    public function collectReturnsEmptyWhenFileNameIsNull(): void
    {
        $reflection = self::createStub(ReflectionClass::class);
        $reflection->method('getFileName')->willReturn(null);

        $items = iterator_to_array(new Collector()->collect($reflection), false);

        self::assertSame([], $items);
    }

    #[Test]
    public function collectReturnsEmptyWhenFunctionsFileNotFound(): void
    {
        $reflection = self::createStub(ReflectionClass::class);
        $reflection->method('getFileName')->willReturn('/nonexistent/path/SomeClass.php');

        $items = iterator_to_array(new Collector()->collect($reflection), false);

        self::assertSame([], $items);
    }
}
