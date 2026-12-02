<?php

declare(strict_types=1);

namespace App\Shared\Contract\Billing;

final readonly class OrderReadyForInvoicing
{
    public const ROUTING_KEY = 'order.ready_for_invoicing.v1';

    /** @param array<string, mixed> $snapshot */
    public function __construct(public string $orderId, public array $snapshot)
    {
    }
}
