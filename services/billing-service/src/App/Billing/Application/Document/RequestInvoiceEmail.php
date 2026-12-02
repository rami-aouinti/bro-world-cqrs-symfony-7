<?php

declare(strict_types=1);

namespace App\Billing\Application\Document;

use App\Shared\Application\Command\CommandInterface;

final readonly class RequestInvoiceEmail implements CommandInterface
{
    public function __construct(public string $id, public string $ownerHash, public string $recipient)
    {
    }
}
