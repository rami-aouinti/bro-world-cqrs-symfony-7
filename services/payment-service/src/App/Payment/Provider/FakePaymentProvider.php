<?php
declare(strict_types=1);
namespace App\Payment\Provider;

use App\Commerce\PaymentRequest;

/** Explicitly simulated authorization, never a proof of an external payment. */
final class FakePaymentProvider
{
    public function authorize(PaymentRequest $request): string
    {
        if ($request->provider!=='fake') throw new \DomainException('Only fake payments supported');
        return $request->status();
    }
}
