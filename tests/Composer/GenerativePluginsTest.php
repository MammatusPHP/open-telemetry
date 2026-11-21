<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\Composer;

use Mammatus\OpenTelemetry\Composer\MonkeyPatcher;
use Mammatus\OpenTelemetry\Composer\WithSpanRegisterer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use WyriHaximus\AsyncTestUtilities\AsyncTestCase;
use WyriHaximus\Composer\GenerativePluginTooling\GenerativePlugin;

final class GenerativePluginsTest extends AsyncTestCase
{
    use AssertsGenerativePlugin;

    /** @return iterable<string, array{pluginClass: class-string<GenerativePlugin>, init: string, collected: string, completion: string, expectedCollectors: int<0, max>}> */
    public static function providePlugins(): iterable
    {
        yield 'monkey-patcher' => [
            'pluginClass' => MonkeyPatcher::class,
            'init' => 'Locating react/async functions file',
            'collected' => 'Found %d file(s) to monkey patch',
            'completion' => 'Monkey Patched React\Async\async to Mammatus\OpenTelemetry\async in %s second(s)',
            'expectedCollectors' => 1,
        ];

        yield 'with-span-registerer' => [
            'pluginClass' => WithSpanRegisterer::class,
            'init' => 'Locating #[WithSpan] classes',
            'collected' => 'Found %d #[WithSpan] class(es)',
            'completion' => 'Generated WithSpan registrar in %s second(s)',
            'expectedCollectors' => 1,
        ];
    }

    /**
     * @param class-string<GenerativePlugin> $pluginClass
     * @param int<0, max>                    $expectedCollectors
     */
    #[Test]
    #[DataProvider('providePlugins')]
    public function metadata(
        string $pluginClass,
        string $init,
        string $collected,
        string $completion,
        int $expectedCollectors,
    ): void {
        $this->assertGenerativePluginName($pluginClass);
        $this->assertGenerativePluginLog($pluginClass, $init, $collected, $completion);
        $this->assertGenerativePluginHasFiltersAndCollectors(new $pluginClass(), $expectedCollectors);
    }
}
