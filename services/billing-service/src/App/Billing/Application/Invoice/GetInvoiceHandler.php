<?php

declare(strict_types=1);

namespace App\Billing\Application\Invoice;

use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class GetInvoiceHandler implements QueryHandlerInterface
{
    public function __construct(private InvoiceReadRepository $invoices)
    {
    }

    public function __invoke(GetInvoice $query): ?InvoiceView
    {
        return $this->invoices->find($query->id, $query->ownerHash);
    }
}
