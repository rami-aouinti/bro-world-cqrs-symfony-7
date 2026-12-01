<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\CreateProduct;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ValueObject\Money;

final class CreateProductHandler implements CommandHandlerInterface
{
    public function __construct(private readonly ProductRepositoryInterface $repository) {}

    public function __invoke(CreateProductCommand $command): void
    {
        $product = Product::create($command->id, $command->name, new Money($command->cents, $command->currency), $command->legacy);
        $this->repository->store($product);
    }
}
