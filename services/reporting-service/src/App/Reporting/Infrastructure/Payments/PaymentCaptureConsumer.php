<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Payments;

use App\Payment\Messaging\PaymentEvent;
use App\Reporting\Application\Payments\ConflictingPaymentCapture;
use App\Reporting\Application\Payments\PaymentCaptureWriter;
use App\Reporting\Domain\PaymentCapture;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'reporting_payment_captures')]
final readonly class PaymentCaptureConsumer
{
    public function __construct(private PaymentCaptureWriter $writer) {}

    public function __invoke(PaymentEvent $event): void
    {
        try {
            $this->writer->record(PaymentCapture::fromPayload($event->payload));
        } catch (\InvalidArgumentException | ConflictingPaymentCapture $exception) {
            throw new UnrecoverableMessageHandlingException($exception->getMessage(), 0, $exception);
        }
    }
}
