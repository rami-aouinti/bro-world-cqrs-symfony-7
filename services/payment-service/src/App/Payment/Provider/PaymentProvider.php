<?php
declare(strict_types=1);
namespace App\Payment\Provider;

interface PaymentProvider
{
    /** Retrieve a provider-side resource without moving money. */
    public function inspect(string $reference): array;
}
