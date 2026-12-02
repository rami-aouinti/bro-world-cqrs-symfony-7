<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller\User;

use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Application\Query\QueryBusInterface;
use App\User\Application\Wishlist\{ChangeWishlistCommand, GetWishlistQuery};
use App\User\Domain\Profile;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/users/me/wishlist')]
final readonly class WishlistController
{
    public function __construct(private CommandBusInterface $commands, private QueryBusInterface $queries) {}

    #[Route('', methods: ['GET'])]
    public function get(#[CurrentUser] TokenUser $user): JsonResponse
    {
        $ids = $this->queries->ask(new GetWishlistQuery(Profile::idFor($user->issuer, $user->subject)));
        return new JsonResponse(['items' => $ids], headers: ['Cache-Control' => 'private, no-store']);
    }

    #[Route('/items/{productId}', methods: ['PUT', 'DELETE'])]
    public function item(#[CurrentUser] TokenUser $user, string $productId, Request $request): JsonResponse
    {
        return $this->change($user, $request->isMethod('PUT') ? 'add' : 'remove', [$productId]);
    }

    #[Route('/items', methods: ['DELETE'])]
    public function clear(#[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->change($user, 'clear');
    }

    #[Route('/merge', methods: ['POST'])]
    public function merge(#[CurrentUser] TokenUser $user, Request $request): JsonResponse
    {
        $ids = $request->toArray()['productIds'] ?? null;
        if (!is_array($ids) || !array_is_list($ids)) {
            throw new \InvalidArgumentException('productIds must be a list.');
        }
        return $this->change($user, 'merge', $ids);
    }

    private function change(TokenUser $user, string $action, array $ids = []): JsonResponse
    {
        $this->commands->handle(new ChangeWishlistCommand(Profile::idFor($user->issuer, $user->subject), $action, $ids));
        return $this->get($user);
    }
}
