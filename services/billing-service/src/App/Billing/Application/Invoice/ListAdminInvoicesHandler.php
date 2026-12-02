<?php
declare(strict_types=1);
namespace App\Billing\Application\Invoice;
use App\Shared\Application\Query\QueryHandlerInterface;
final readonly class ListAdminInvoicesHandler implements QueryHandlerInterface
{
    public function __construct(private InvoiceReadRepository $invoices) {}
    public function __invoke(ListAdminInvoices $query): array
    {
        return $this->invoices->listForAdmin($query->beforeId,$query->ready,$query->number);
    }
}
