<?php

declare(strict_types=1);

namespace App\Billing\Application\Invoice;

use App\Billing\Domain\Invoice\InvoiceSnapshot;
use App\Shared\Application\Command\CommandInterface;

final readonly class IssueInvoice implements CommandInterface
{
    public function __construct(public InvoiceSnapshot $snapshot)
    {
    }
}
