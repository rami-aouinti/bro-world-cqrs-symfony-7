<?php

declare(strict_types=1);

namespace App\Billing\Application\Document;

use App\Shared\Application\Query\QueryInterface;

final readonly class GetInvoicePdf implements QueryInterface
{
    public function __construct(public string $id, public ?string $ownerHash)
    {
    }
}
