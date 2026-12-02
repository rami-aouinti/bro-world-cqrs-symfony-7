<?php

declare(strict_types=1);

namespace App\Billing\Application\CreditNote;

use App\Shared\Application\Query\QueryInterface;

final readonly class GetCreditNote implements QueryInterface
{
    public function __construct(public string $invoiceId, public string $id, public ?string $ownerHash)
    {
    }
}
