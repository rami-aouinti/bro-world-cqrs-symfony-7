<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Returns\Domain\InspectedReturnLine;
use App\Shared\Application\Command\CommandInterface;

final readonly class InspectReturn implements CommandInterface
{
    /** @param non-empty-array<string, InspectedReturnLine> $lines */
    public function __construct(
        public string $id,
        public string $actor,
        public \DateTimeImmutable $at,
        public array $lines,
    ) {
    }
}
