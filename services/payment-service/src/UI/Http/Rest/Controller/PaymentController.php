<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Commerce\PaymentStore;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Ramsey\Uuid\Uuid;

final readonly class PaymentController
{
    public function __construct(private Connection $db, private PaymentStore $payments) {}

    #[Route('/payments/{id}', methods: ['GET'])]
    public function get(string $id, #[CurrentUser] TokenUser $user): JsonResponse
    {
        if (!Uuid::isValid($id)) {
            return new JsonResponse(['error' => 'Invalid order ID'], 400);
        }
        $row = $this->db->fetchAssociative(
            'SELECT order_id,cents,currency,status,created_at FROM shop_payments WHERE order_id=? AND owner_hash=?',
            [strtolower($id), hash('sha256', $user->issuer."\n".$user->subject)]
        );
        return $row ? new JsonResponse($row) : new JsonResponse(['error' => 'Payment not found'], 404);
    }

    #[Route('/payments/internal/{id}', methods: ['PUT'])]
    public function pay(string $id, Request $request): JsonResponse
    {
        $secret = getenv('COMMERCE_INTERNAL_SECRET');
        if (!$secret || !hash_equals($secret, $request->headers->get('X-Commerce-Secret', ''))) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }
        try {
            $row = $this->payments->record($id, $request->toArray());
        } catch (JsonException|\InvalidArgumentException) {
            return new JsonResponse(['error' => 'Invalid payment'], 400);
        } catch (\DomainException) {
            return new JsonResponse(['error' => 'Payment conflict'], 409);
        } catch (\Doctrine\DBAL\Exception) {
            return new JsonResponse(['error' => 'Payment storage unavailable; retry the same order'], 503);
        }
        return new JsonResponse(['status' => $row['status'], 'order_id' => $row['order_id']]);
    }

    #[Route('/payments/admin', methods: ['GET'], priority: 10)]
    public function list(Request $request): JsonResponse
    {
        $limit = filter_var($request->query->get('limit', '100'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        $offset = filter_var($request->query->get('offset', '0'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        $status = $request->query->get('status');
        if ($limit === false || $offset === false || ($status !== null && !in_array($status, ['authorized', 'declined'], true))) {
            return new JsonResponse(['error' => 'Invalid filters'], 400);
        }
        $where = $status === null ? '' : ' WHERE status=?';
        $params = $status === null ? [] : [$status];
        $items = $this->db->fetchAllAssociative('SELECT order_id,cents,currency,status,created_at FROM shop_payments'.$where.' ORDER BY created_at DESC, order_id DESC LIMIT '.$limit.' OFFSET '.$offset, $params);
        return new JsonResponse(['items' => $items, 'limit' => $limit, 'offset' => $offset]);
    }
}
