<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Payments;

use App\Payment\Messaging\PaymentEvent;
use App\Reporting\Application\Payments\ConflictingPaymentMovement;
use App\Reporting\Application\Payments\PaymentMovementWriter;
use App\Reporting\Domain\PaymentMovement;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'reporting_payment_captures')]
final readonly class PaymentMovementConsumer
{
    public function __construct(private PaymentMovementWriter $writer) {}

    public function __invoke(PaymentEvent $event): void
    {
        try {
            $this->writer->record(PaymentMovement::fromPayload($event->payload));
        } catch (\InvalidArgumentException | ConflictingPaymentMovement $exception) {
            throw new UnrecoverableMessageHandlingException($exception->getMessage(), 0, $exception);
        }
    }
}
