<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Command\CommandInterface;

final readonly class ExecuteRefund implements CommandInterface
{
    public function __construct(public string $returnId, public string $authorization)
    {
    }
}
