<?php

declare(strict_types=1);

namespace App\Reporting\Application\Payments;

interface PaymentSummaryReader
{
    public function read(GetPaymentSummary $query): PaymentSummary;
}
