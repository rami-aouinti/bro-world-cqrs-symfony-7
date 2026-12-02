<?php
declare(strict_types=1);

namespace App\User\Application\Wishlist;

use App\Shared\Application\Command\CommandInterface;

final readonly class ChangeWishlistCommand implements CommandInterface
{
    /** @param list<string> $productIds */
    public function __construct(public string $ownerId, public string $action, public array $productIds = []) {}
}
