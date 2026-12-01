<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\ChangeProductPrice;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ValueObject\Money;

final class ChangeProductPriceHandler implements CommandHandlerInterface
{
    public function __construct(private readonly ProductRepositoryInterface $repository) {}

    public function __invoke(ChangeProductPriceCommand $command): void
    {
        $product = $this->repository->get($command->id);
        $product->changePrice(new Money($command->cents, $command->currency));
        $this->repository->store($product);
    }
}
