<?php

declare(strict_types=1);

namespace App\Billing\Application\Invoice;

use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class ListInvoicesHandler implements QueryHandlerInterface
{
    public function __construct(private InvoiceReadRepository $invoices)
    {
    }

    /** @return list<InvoiceView> */
    public function __invoke(ListInvoices $query): array
    {
        return $this->invoices->listForOwner($query->ownerHash, $query->beforeId);
    }
}
