<?php
declare(strict_types=1);

namespace App\User\Application\Wishlist;

use App\Shared\Application\Query\QueryInterface;

final readonly class GetWishlistQuery implements QueryInterface
{
    public function __construct(public string $ownerId) {}
}
