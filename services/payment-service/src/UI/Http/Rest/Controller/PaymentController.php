<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Commerce\PaymentStore;
use BroWorld\Core\Security\TokenUser;
use App\Payment\Application\PaymentQuery;
use App\Payment\Application\PaymentLifecycle;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Ramsey\Uuid\Uuid;

final readonly class PaymentController
{
    public function __construct(private PaymentQuery $queries, private PaymentStore $payments, private PaymentLifecycle $lifecycle) {}

    #[Route('/payments/{id}', methods: ['GET'])]
    public function get(string $id, #[CurrentUser] TokenUser $user): JsonResponse
    {
        if (!Uuid::isValid($id)) {
            return new JsonResponse(['error' => 'Invalid order ID'], 400);
        }
        $row = $this->queries->owned(strtolower($id), hash('sha256', $user->issuer."\n".$user->subject));
        return $row ? new JsonResponse($row) : new JsonResponse(['error' => 'Payment not found'], 404);
    }

    #[Route('/payments/internal/{id}', methods: ['GET'])]
    public function recoveryStatus(string $id, Request $request): JsonResponse
    {
        $secret = getenv('COMMERCE_INTERNAL_SECRET');
        if (!$secret || !hash_equals($secret, $request->headers->get('X-Commerce-Secret', ''))) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }
        $owner = $request->headers->get('X-Order-Owner', '');
        if (!Uuid::isValid($id) || !preg_match('/^[a-f0-9]{64}$/D', $owner)) {
            return new JsonResponse(['error' => 'Invalid order or owner'], 400);
        }
        $row = $this->queries->owned(strtolower($id), $owner);
        return new JsonResponse($row ?: ['error' => 'Payment not found'], $row ? 200 : 404, ['Cache-Control' => 'no-store']);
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

    #[Route('/payments/admin/{id}', methods: ['GET'], priority: 20)]
    public function adminDetail(string $id): JsonResponse
    {
        if (!Uuid::isValid($id)) return new JsonResponse(['error'=>'Invalid order ID'],400);
        $row = $this->queries->adminById(strtolower($id));
        return $row ? new JsonResponse($row) : new JsonResponse(['error'=>'Payment not found'],404);
    }

    #[Route('/payments/admin/{id}/refund', methods: ['POST'], priority: 20)]
    public function adminRefund(string $id, Request $request): JsonResponse
    {
        if (!Uuid::isValid($id)) return new JsonResponse(['error'=>'Invalid order ID'],400);
        try {
            $data = $request->toArray();
            $amount = $data['cents'] ?? null;
            if (!is_int($amount) || $amount < 1 || !Uuid::isValid($request->headers->get('Idempotency-Key',''))) {
                throw new \InvalidArgumentException('Invalid refund request');
            }
            return new JsonResponse($this->lifecycle->execute($id,$request->headers->get('Idempotency-Key'), 'refund', $amount));
        } catch (JsonException|\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invalid refund request'],400);
        } catch (\OutOfBoundsException) {
            return new JsonResponse(['error'=>'Payment not found'],404);
        } catch (\DomainException) {
            return new JsonResponse(['error'=>'Refund exceeds the refundable balance or conflicts with an existing operation'],409);
        } catch (\Doctrine\DBAL\Exception) {
            return new JsonResponse(['error'=>'Payment storage unavailable; retry with the same idempotency key'],503);
        }
    }

    #[Route('/payments/admin', methods: ['GET'], priority: 10)]
    public function list(Request $request): JsonResponse
    {
        $limit = filter_var($request->query->get('limit', '100'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        $offset = filter_var($request->query->get('offset', '0'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        $status = $request->query->get('status');
        if ($limit === false || $offset === false || ($status !== null && !in_array($status, ['authorized', 'declined', 'captured', 'cancelled', 'partially_refunded', 'refunded'], true))) {
            return new JsonResponse(['error' => 'Invalid filters'], 400);
        }
        $items = $this->queries->recent($limit, $offset, $status);
        return new JsonResponse(['items' => $items, 'limit' => $limit, 'offset' => $offset]);
    }
    #[Route('/payments/internal/{id}/{action}', methods: ['POST'], requirements: ['action'=>'capture|cancel|refund'])]
    public function operate(string $id, string $action, Request $request): JsonResponse
    {
        $secret = getenv('COMMERCE_INTERNAL_SECRET');
        if (!$secret || !hash_equals($secret, $request->headers->get('X-Commerce-Secret', ''))) {
            return new JsonResponse(['error'=>'Forbidden'],403);
        }
        try {
            $data = $request->getContent() === '' ? [] : $request->toArray();
            $amount = $data['cents'] ?? 0;
            if (!is_int($amount)) throw new \InvalidArgumentException('Invalid amount');
            return new JsonResponse($this->lifecycle->execute($id,$request->headers->get('Idempotency-Key',''),$action,$amount));
        } catch (JsonException|\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invalid operation'],400);
        } catch (\OutOfBoundsException) {
            return new JsonResponse(['error'=>'Payment not found'],404);
        } catch (\DomainException) {
            return new JsonResponse(['error'=>'Payment transition or operation conflict'],409);
        } catch (\Doctrine\DBAL\Exception) {
            return new JsonResponse(['error'=>'Payment storage unavailable'],503);
        }
    }
}
