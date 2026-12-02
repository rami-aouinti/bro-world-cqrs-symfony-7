<?php

declare(strict_types=1);

namespace App\Reporting\Application\Payments;

use App\Reporting\Domain\PaymentMovement;

interface PaymentMovementWriter
{
    public function record(PaymentMovement $movement): void;
}
