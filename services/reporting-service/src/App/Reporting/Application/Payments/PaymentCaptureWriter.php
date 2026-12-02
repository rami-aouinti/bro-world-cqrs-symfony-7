<?php

declare(strict_types=1);

namespace App\Reporting\Application\Payments;

use App\Reporting\Domain\PaymentCapture;

interface PaymentCaptureWriter
{
    public function record(PaymentCapture $capture): void;
}
