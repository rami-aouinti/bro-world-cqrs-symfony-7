<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Application\SendNotification;
use App\Notification\Domain\EmailNotification;
use App\Shared\Contract\Billing\InvoiceEmailRequested;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'notification_invoice_email')]
final readonly class InvoiceEmailConsumer
{
    public function __construct(private Queue $queue, private string $shopOrigin)
    {
    }

    public function __invoke(InvoiceEmailRequested $message): void
    {
        $parts = parse_url($this->shopOrigin);
        if (!is_array($parts) || !in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            || !isset($parts['host'])
            || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])
            || !in_array($parts['path'] ?? '', ['', '/'], true)
            || filter_var($this->shopOrigin, FILTER_VALIDATE_URL) === false
        ) {
            throw new \RuntimeException('Configure the Store origin for invoice notifications');
        }

        try {
            $email = new EmailNotification(
                $message->recipient,
                ($message->paymentConfirmed ? 'Payment successful – invoice ' : 'Your invoice ').$message->invoiceNumber,
                ($message->paymentConfirmed ? "Thank you for your order. Your payment was confirmed.\n\n" : "")."Your invoice is available in your account. Sign in to view and download it:\n"
                    .rtrim($this->shopOrigin, '/').'/profile?tab=invoices',
                $message->invoiceId, $message->sha256, $message->invoiceNumber,
            );
            $this->queue->enqueue(new SendNotification(
                $message->eventId,
                hash('sha256', 'billing:invoice-email'),
                $email,
            ));
        } catch (\InvalidArgumentException | \DomainException $exception) {
            throw new UnrecoverableMessageHandlingException('Invalid invoice notification', 0, $exception);
        }
    }
}
