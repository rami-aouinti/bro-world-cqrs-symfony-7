<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Returns\Domain\ReturnDecision;
use App\Shared\Application\Command\CommandInterface;

final readonly class DecideReturn implements CommandInterface
{
    public function __construct(public string $id, public ReturnDecision $decision)
    {
    }
}
