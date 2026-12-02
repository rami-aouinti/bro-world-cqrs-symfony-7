<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Commerce\Billing\RequestOrderInvoice;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final readonly class OrderInvoiceController
{
    public function __construct(private RequestOrderInvoice $invoices)
    {
    }

    #[Route('/orders/admin/{id}/invoice-request', requirements: [
        'id' => '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}',
    ], methods: ['PUT'], priority: 20)]
    public function requestInvoice(string $id, Request $request): JsonResponse
    {
        if (strlen($request->getContent()) > 262144) {
            return $this->response(['error' => 'Invoice snapshot is too large'], 413);
        }

        try {
            $submitted = $this->invoices->submit(strtolower($id), $request->toArray());

            return $submitted
                ? $this->response(['order_id' => strtolower($id), 'accepted' => true], 202)
                : $this->response(['error' => 'Order not found'], 404);
        } catch (JsonException | \JsonException) {
            return $this->response(['error' => 'Invalid invoice snapshot JSON'], 400);
        } catch (\InvalidArgumentException $exception) {
            return $this->response(['error' => $exception->getMessage()], 400);
        } catch (\DomainException $exception) {
            return $this->response(['error' => $exception->getMessage()], 409);
        }
    }

    /** @param array<string, mixed> $data */
    private function response(array $data, int $status): JsonResponse
    {
        return new JsonResponse($data, $status, ['Cache-Control' => 'private, no-store']);
    }
}
