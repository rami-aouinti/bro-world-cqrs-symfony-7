<?php
declare(strict_types=1);

namespace App\User\Application\Wishlist;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\User\Infrastructure\WishlistStore;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final readonly class ChangeWishlistHandler implements CommandHandlerInterface
{
    private const LIMIT = 50;

    public function __construct(private WishlistStore $store) {}

    public function __invoke(ChangeWishlistCommand $command): void
    {
        if (count($command->productIds) > self::LIMIT) {
            throw new \InvalidArgumentException('Too many product IDs.');
        }

        $ids = [];
        foreach ($command->productIds as $id) {
            if (!is_string($id) || !Uuid::isValid($id)) {
                throw new \InvalidArgumentException('Invalid product ID.');
            }
            $ids[] = strtolower($id);
        }

        $this->store->update($command->ownerId, static function (array $current) use ($command, $ids): array {
            $merged = array_values(array_unique([...$current, ...$ids]));
            return match ($command->action) {
                'clear' => [],
                'remove' => array_values(array_diff($current, $ids)),
                'merge' => array_slice($merged, 0, self::LIMIT),
                'add' => count($merged) <= self::LIMIT ? $merged : throw new ConflictHttpException('Wishlist is full.'),
            };
        });
    }
}
