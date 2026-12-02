<?php

declare(strict_types=1);

namespace App\Billing\Application\Invoice;

use App\Shared\Application\Query\QueryInterface;

final readonly class ListInvoices implements QueryInterface
{
    public function __construct(public string $ownerHash, public ?string $beforeId)
    {
    }
}
