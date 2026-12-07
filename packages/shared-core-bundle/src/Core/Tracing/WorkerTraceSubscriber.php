<?php
declare(strict_types=1);

namespace BroWorld\Core\Tracing;

use Psr\Log\LoggerInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Symfony\Component\Messenger\Event\WorkerMessageHandledEvent;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Event\WorkerStoppedEvent;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;

final class WorkerTraceSubscriber implements EventSubscriberInterface
{
    private ?int $start = null;
    private ?string $correlationId = null;

    public function __construct(private readonly LoggerInterface $logger) {}

    public static function getSubscribedEvents(): array
    {
        return [
            WorkerMessageReceivedEvent::class => ['received', 100],
            WorkerMessageHandledEvent::class => ['handled', 0],
            WorkerMessageFailedEvent::class => ['failed', -100],
            WorkerStoppedEvent::class => 'reset',
        ];
    }

    public function received(WorkerMessageReceivedEvent $event): void
    {
        $this->reset();
        $stamp = $event->getEnvelope()->last(CorrelationStamp::class);
        $this->correlationId = $stamp instanceof CorrelationStamp && Uuid::isValid($stamp->id)
            ? $stamp->id : Uuid::uuid4()->toString();
        $this->start = hrtime(true);
    }

    public function handled(WorkerMessageHandledEvent $event): void
    {
        $this->finish($event->getEnvelope(), true, false);
    }

    public function failed(WorkerMessageFailedEvent $event): void
    {
        $this->finish($event->getEnvelope(), false, $event->willRetry());
    }

    public function reset(): void
    {
        $this->start = null;
        $this->correlationId = null;
    }

    private function finish(Envelope $envelope, bool $success, bool $retry): void
    {
        try {
            if ($this->start === null || $this->correlationId === null) {
                return;
            }
            $stamp = $envelope->last(CorrelationStamp::class);
            $this->logger->info('BW trace observation', [
                'correlation_id' => $this->correlationId,
                'kind' => 'consumer',
                'operation' => $envelope->getMessage()::class,
                'duration_ms' => (hrtime(true) - $this->start) / 1e6,
                'success' => $success,
                'retry' => $retry,
                'attempt' => 1 + RedeliveryStamp::getRetryCountFromEnvelope($envelope),
                'correlation_origin' => $stamp instanceof CorrelationStamp ? 'propagated' : 'local',
            ]);
        } finally {
            $this->reset();
        }
    }
}
