<?php

declare(strict_types=1);

namespace App\Inventory\Application\Command;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Inventory\Domain\Repository\StockRepository;

final class StockHandler implements CommandHandlerInterface
{
    public function __construct(private readonly StockRepository $repository) {}
    public function __invoke(StockCommand $command): void
    {
        $stock=$this->repository->get($command->productId);
        switch ($command->action) {
            case 'receive': $stock->receive($command->quantity ?? 0); break;
            case 'reserve': $stock->reserve($command->reservationId ?? '', $command->quantity ?? 0); break;
            case 'release': $stock->release($command->reservationId ?? ''); break;
            case 'reverse': $stock->reverse($command->reservationId ?? ''); break;
            case 'confirm': $stock->confirm($command->reservationId ?? ''); break;
            default: throw new \InvalidArgumentException('Unknown inventory command.');
        }
        $this->repository->store($stock);
    }
}
