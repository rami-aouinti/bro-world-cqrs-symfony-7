<?php

declare(strict_types=1);

namespace App\Billing\Application\Invoice;

use App\Billing\Domain\Invoice\InvoiceSnapshot;

interface InvoiceRepository
{
    public function issue(InvoiceSnapshot $snapshot): void;
}
