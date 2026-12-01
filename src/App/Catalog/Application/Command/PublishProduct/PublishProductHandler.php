<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\PublishProduct;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ValueObject\Money;

final class PublishProductHandler implements CommandHandlerInterface
{
    public function __construct(private readonly ProductRepositoryInterface $repository) {}

    public function __invoke(PublishProductCommand $command): void
    {
        $product = $this->repository->get($command->id);
        $product->publish();
        $this->repository->store($product);
    }
}
