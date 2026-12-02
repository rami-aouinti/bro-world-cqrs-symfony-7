<?php

declare(strict_types=1);

namespace App\Billing\Application\Invoice;

use App\Shared\Application\Query\QueryInterface;

final readonly class GetInvoice implements QueryInterface
{
    public function __construct(public string $id, public ?string $ownerHash)
    {
    }
}
