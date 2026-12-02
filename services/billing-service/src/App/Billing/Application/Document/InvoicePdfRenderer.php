<?php

declare(strict_types=1);

namespace App\Billing\Application\Document;

use App\Billing\Application\Invoice\InvoiceView;

interface InvoicePdfRenderer
{
    public function render(InvoiceView $invoice): string;
}
