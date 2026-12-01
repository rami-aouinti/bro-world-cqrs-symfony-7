<?php
declare(strict_types=1);
namespace App\Payment\Messaging;
final readonly class PaymentEvent
{
    public function __construct(public array $payload) {}
}
