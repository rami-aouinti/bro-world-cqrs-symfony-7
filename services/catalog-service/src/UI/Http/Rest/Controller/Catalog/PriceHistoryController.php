<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;

use App\Catalog\Application\Pricing\PriceHistory;
use Broadway\EventStore\EventStreamNotFoundException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class PriceHistoryController
{
    public function __construct(private PriceHistory $history) {}

    #[Route('/catalog/pricing/{id}/history', methods: ['GET'])]
    public function history(string $id): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        if (!Uuid::isValid($id)) {
            return new JsonResponse(['error' => 'Invalid product ID'], 400, $headers);
        }
        try {
            $items = $this->history->forProduct($id);
        } catch (EventStreamNotFoundException) {
            $items = [];
        }
        if ($items === []) {
            return new JsonResponse(['error' => 'Product not found'], 404, $headers);
        }
        return new JsonResponse(['items' => $items], 200, $headers);
    }
}
