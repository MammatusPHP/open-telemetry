<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry;

use Mammatus\LifeCycleEvents\Kernel;
use Mammatus\LifeCycleEvents\Shutdown;
use Mammatus\OpenTelemetry\Otlp;
use Mockery;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Instrumentation\ContextKeys;
use OpenTelemetry\API\Logs\LogRecord;
use OpenTelemetry\API\Logs\NoopLogger;
use OpenTelemetry\API\Metrics\Noop\NoopMeter;
use OpenTelemetry\API\Trace\NoopTracer;
use OpenTelemetry\Context\Context;
use OpenTelemetry\SDK\Trace\TracerProvider;
use PHPUnit\Framework\Attributes\Test;
use React\Http\Browser;
use React\Http\Message\Response;
use Throwable;
use WyriHaximus\AsyncTestUtilities\AsyncTestCase;

use function array_filter;
use function count;
use function React\Async\await;
use function React\Promise\resolve;
use function React\Promise\set_rejection_handler;
use function React\Promise\Timer\sleep;
use function str_ends_with;

final class OtlpTest extends AsyncTestCase
{
    #[Test]
    public function lifecycle(): void
    {
        /** @phpstan-ignore staticMethod.internal */
        Globals::reset();
        $urls    = [];
        $browser = Mockery::mock(Browser::class);
        $browser->shouldReceive('request')->andReturnUsing(static function (string $method, string $url) use (&$urls): mixed {
            $urls[] = $url;

            return resolve(new Response());
        });
        $exports = static function (string $signal) use (&$urls): int {
            return count(array_filter($urls, static fn (string $url): bool => str_ends_with($url, '/v1/' . $signal)));
        };

        $otlp = new Otlp($browser);
        $otlp->kernel(new Kernel());

        $tracer = Globals::tracerProvider()->getTracer('test');
        for ($i = 1; $i < 13; $i++) {
            $tracer->spanBuilder('span')->startSpan()->end();
        }

        self::assertSame(0, $exports('traces'));
        $tracer->spanBuilder('span')->startSpan()->end();
        self::assertSame(1, $exports('traces'), 'Spans are exported in batches of 13');

        $tracer->spanBuilder('span')->startSpan()->end();
        Globals::meterProvider()->getMeter('test')->createCounter('counter')->add(1);
        Globals::loggerProvider()->getLogger('test')->emit(new LogRecord('message'));

        await(sleep(0.5));
        self::assertSame([1, 0, 0], [$exports('traces'), $exports('metrics'), $exports('logs')], 'Nothing is flushed before a second has passed');

        await(sleep(0.6));
        self::assertSame([2, 1, 1], [$exports('traces'), $exports('metrics'), $exports('logs')], 'Every provider is flushed each second');

        $otlp->shutdown(new Shutdown());
        await(sleep(3.1));

        /** @phpstan-ignore staticMethod.internalClass */
        self::assertNull(Context::getCurrent()->get(ContextKeys::tracerProvider()));
        // Detached providers are still reachable through the Globals initializer, but shut down
        $tracerProvider = Globals::tracerProvider();
        self::assertInstanceOf(TracerProvider::class, $tracerProvider);
        self::assertInstanceOf(NoopTracer::class, $tracerProvider->getTracer('test'));
        self::assertInstanceOf(NoopMeter::class, Globals::meterProvider()->getMeter('test'));
        self::assertInstanceOf(NoopLogger::class, Globals::loggerProvider()->getLogger('test'));

        /** @phpstan-ignore staticMethod.internal */
        Globals::reset();
    }

    #[Test]
    public function shutdownWithoutKernel(): void
    {
        $rejections = [];
        $previous   = set_rejection_handler(static function (Throwable $throwable) use (&$rejections): void {
            $rejections[] = $throwable;
        });

        try {
            $browser = Mockery::mock(Browser::class);
            $browser->shouldReceive('request')->andReturn(resolve(new Response()));

            new Otlp($browser)->shutdown(new Shutdown());
            await(sleep(3.1));
        } finally {
            set_rejection_handler($previous);
        }

        self::assertSame([], $rejections);
    }
}
