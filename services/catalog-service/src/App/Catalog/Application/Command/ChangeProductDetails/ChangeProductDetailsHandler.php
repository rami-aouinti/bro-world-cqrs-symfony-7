<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\ChangeProductDetails;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\ValueObject\{Sku, ProductDescription};

final class ChangeProductDetailsHandler implements CommandHandlerInterface
{
    public function __construct(private readonly ProductRepositoryInterface $repository) {}
    public function __invoke(ChangeProductDetailsCommand $command): void
    {
        $product = $this->repository->get($command->id);
        $product->changeDetails(new Sku($command->sku), new ProductDescription($command->description));
        $this->repository->store($product);
    }
}
