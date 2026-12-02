<?php
declare(strict_types=1);

namespace App\User\Application\Wishlist;

use App\Shared\Application\Query\QueryHandlerInterface;
use App\User\Infrastructure\WishlistStore;

final readonly class GetWishlistHandler implements QueryHandlerInterface
{
    public function __construct(private WishlistStore $store) {}

    public function __invoke(GetWishlistQuery $query): array
    {
        return $this->store->read($query->ownerId);
    }
}
