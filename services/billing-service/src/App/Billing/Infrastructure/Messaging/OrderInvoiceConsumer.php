<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Messaging;

use App\Billing\Application\Invoice\InvoiceConflict;
use App\Billing\Application\Invoice\IssueInvoice;
use App\Billing\Domain\Invoice\InvoiceSnapshot;
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Contract\Billing\OrderReadyForInvoicing;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'billing_order_invoices')]
final readonly class OrderInvoiceConsumer
{
    public function __construct(private CommandBusInterface $commands, private \Doctrine\DBAL\Connection $db, private \App\Billing\Application\Document\AutomaticInvoiceEmail $emails)
    {
    }

    public function __invoke(OrderReadyForInvoicing $message): void
    {
        try {
            $this->db->transactional(function () use ($message): void {
                $this->commands->handle(new IssueInvoice(InvoiceSnapshot::fromArray($message->orderId, $message->snapshot)));
                $this->emails->register($message->orderId, $message->snapshot['verified_email'] ?? null);
            });
        } catch (\InvalidArgumentException | InvoiceConflict $exception) {
            throw new UnrecoverableMessageHandlingException($exception->getMessage(), 0, $exception);
        }
    }
}
