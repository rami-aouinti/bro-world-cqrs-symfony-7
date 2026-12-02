<?php

declare(strict_types=1);

namespace App\Billing\Application\Invoice;

use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class IssueInvoiceHandler implements CommandHandlerInterface
{
    public function __construct(private InvoiceRepository $invoices)
    {
    }

    public function __invoke(IssueInvoice $command): void
    {
        $this->invoices->issue($command->snapshot);
    }
}
