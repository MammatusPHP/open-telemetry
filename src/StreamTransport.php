<?php

declare(strict_types=1);

namespace Mammatus\OpenTelemetry;

use OpenTelemetry\SDK\Common\Export\TransportInterface;
use OpenTelemetry\SDK\Common\Future\CancellationInterface;
use OpenTelemetry\SDK\Common\Future\CompletedFuture;
use OpenTelemetry\SDK\Common\Future\FutureInterface;
use React\Stream\ThroughStream;

// phpcs:disable
/**
 * @psalm-template TContentType of string
 * @template-implements TransportInterface<TContentType>
 */
final readonly class StreamTransport implements TransportInterface
{
    /**
     * @psalm-param TContentType $contentType
     */
    public function __construct(
        private ThroughStream           $stream,
        private string                  $contentType,
    ) {
    }

    public function contentType(): string
    {
        return $this->contentType;
    }

    /** @phpstan-ignore missingType.generics */
    public function send(string $payload, CancellationInterface|null $cancellation = null): FutureInterface
    {
        $this->stream->write($payload);

        return new CompletedFuture(null);
    }

    public function shutdown(CancellationInterface|null $cancellation = null): bool
    {
        return true;
    }

    public function forceFlush(CancellationInterface|null $cancellation = null): bool
    {
        return true;
    }
}
