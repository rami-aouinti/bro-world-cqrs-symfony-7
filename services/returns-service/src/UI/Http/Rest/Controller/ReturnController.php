<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Returns\Application\Rma\{DecideReturn, ExecuteRefund, GetAdminReturn, GetReturn, InspectReturn, ListOrderReturns, ListReturns, OrderEligibility, OrderUnavailable, RefundPricing, RequestReturn};
use App\Returns\Domain\{InspectedReturnLine, ReturnDecision, ReturnLine, ReturnRequest, ReturnStatus};
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Application\Query\QueryBusInterface;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Exception as StorageException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class ReturnController
{
    private const UUID = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

    public function __construct(
        private CommandBusInterface $commands,
        private QueryBusInterface $queries,
        private OrderEligibility $orders,
        private RefundPricing $refundPricing,
    ) {
    }

    #[Route('/returns/requests/{id}', requirements: ['id' => self::UUID], methods: ['PUT'])]
    public function create(string $id, Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        if (strlen($request->getContent()) > 16384) {
            return $this->error('Request body is too large.', 413);
        }

        try {
            $data = $request->toArray();
            $orderId = $data['order_id'] ?? null;
            $reason = $data['reason'] ?? null;
            $items = $data['lines'] ?? null;
            if (!is_string($orderId) || !is_string($reason) || strlen($reason) > 1024
                || !is_array($items) || !array_is_list($items) || count($items) > 30
            ) {
                throw new \InvalidArgumentException('Invalid return request.');
            }

            $lines = [];
            foreach ($items as $item) {
                $lineId = $item['order_line_id'] ?? null;
                $quantity = $item['quantity'] ?? null;
                if (!is_string($lineId) || !Uuid::isValid($lineId) || !is_int($quantity)) {
                    throw new \InvalidArgumentException('Invalid return line.');
                }
                $lines[] = new ReturnLine(strtolower($lineId), $quantity);
            }

            $return = ReturnRequest::request($id, $orderId, $lines, $reason, new \DateTimeImmutable());
            $owner = $this->owner($user);
            $quantities = $this->orders->quantities($return->orderId, $request->headers->get('Authorization', ''));
            $this->commands->handle(new RequestReturn($return, $owner, $quantities));

            return $this->read($return->id, $user);
        } catch (\InvalidArgumentException|JsonException) {
            return $this->error('Invalid return request.', 400);
        } catch (\OutOfBoundsException) {
            return $this->error('Order not found.', 404);
        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 409);
        } catch (UniqueConstraintViolationException) {
            return $this->error('Return identifier already in use.', 409);
        } catch (OrderUnavailable|StorageException) {
            return $this->error('Return service temporarily unavailable.', 503);
        }
    }

    #[Route('/returns/requests/{id}', requirements: ['id' => self::UUID], methods: ['GET'])]
    public function read(string $id, #[CurrentUser] TokenUser $user): JsonResponse
    {
        try {
            $row = $this->queries->ask(new GetReturn(strtolower($id), $this->owner($user)));

            return $row === null
                ? $this->error('Return not found.', 404)
                : new JsonResponse($row, 200, ['Cache-Control' => 'private, no-store']);
        } catch (StorageException) {
            return $this->error('Return service temporarily unavailable.', 503);
        }
    }

    #[Route('/returns/requests/order/{id}', requirements: ['id' => self::UUID], methods: ['GET'])]
    public function orderReturns(string $id, Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        try {
            $offset = filter_var($request->query->all()['offset'] ?? 0, FILTER_VALIDATE_INT);
            if ($offset === false) {
                throw new \InvalidArgumentException('Invalid pagination.');
            }

            $size = ListOrderReturns::PAGE_SIZE;
            $rows = $this->queries->ask(new ListOrderReturns(strtolower($id), $this->owner($user), $offset));
            $next = $offset + $size;

            return new JsonResponse([
                'items' => array_slice($rows, 0, $size),
                'next_offset' => count($rows) > $size && $next <= 100000 ? $next : null,
            ], 200, ['Cache-Control' => 'private, no-store']);
        } catch (\InvalidArgumentException) {
            return $this->error('Invalid pagination.', 400);
        } catch (StorageException) {
            return $this->error('Return service temporarily unavailable.', 503);
        }
    }

    #[Route('/returns/admin/requests', methods: ['GET'])]
    public function adminList(Request $request): JsonResponse
    {
        try {
            $filters = $request->query->all();
            $rawStatus = $filters['status'] ?? null;
            $status = is_string($rawStatus) ? ReturnStatus::tryFrom($rawStatus) : null;
            $limit = filter_var($filters['limit'] ?? 25, FILTER_VALIDATE_INT);
            $offset = filter_var($filters['offset'] ?? 0, FILTER_VALIDATE_INT);
            if (($rawStatus !== null && $status === null) || $limit === false || $offset === false) {
                throw new \InvalidArgumentException('Invalid filters.');
            }

            $rows = $this->queries->ask(new ListReturns($status, $limit, $offset));
            $next = $offset + $limit;

            return new JsonResponse([
                'items' => array_slice($rows, 0, $limit),
                'next_offset' => count($rows) > $limit && $next <= 100000 ? $next : null,
            ], 200, ['Cache-Control' => 'private, no-store']);
        } catch (\InvalidArgumentException) {
            return $this->error('Invalid status or pagination.', 400);
        } catch (StorageException) {
            return $this->error('Return service temporarily unavailable.', 503);
        }
    }

    #[Route('/returns/admin/requests/{id}', requirements: ['id' => self::UUID], methods: ['GET'])]
    public function adminDetail(string $id): JsonResponse
    {
        try {
            $row = $this->queries->ask(new GetAdminReturn(strtolower($id)));

            return $row === null
                ? $this->error('Return not found.', 404)
                : new JsonResponse($row, 200, ['Cache-Control' => 'private, no-store']);
        } catch (StorageException) {
            return $this->error('Return service temporarily unavailable.', 503);
        }
    }

    #[Route('/returns/admin/requests/{id}/decision', requirements: ['id' => self::UUID], methods: ['PUT'])]
    public function decide(string $id, Request $request, #[CurrentUser] TokenUser $user): Response
    {
        if (strlen($request->getContent()) > 4096) {
            return $this->error('Request body is too large.', 413);
        }

        try {
            $data = $request->toArray();
            $status = is_string($data['status'] ?? null) ? ReturnStatus::tryFrom($data['status']) : null;
            $reason = $data['reason'] ?? null;
            if ($status === null || ($reason !== null && (!is_string($reason) || strlen($reason) > 1024))) {
                throw new \InvalidArgumentException('Invalid return decision.');
            }

            $decision = new ReturnDecision($status, $this->owner($user), new \DateTimeImmutable(), $reason);
            $this->commands->handle(new DecideReturn(strtolower($id), $decision));

            return new Response(status: 204);
        } catch (\InvalidArgumentException|JsonException) {
            return $this->error('Invalid return decision.', 400);
        } catch (\OutOfBoundsException) {
            return $this->error('Return not found.', 404);
        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 409);
        } catch (StorageException) {
            return $this->error('Return service temporarily unavailable.', 503);
        }
    }

    #[Route('/returns/admin/requests/{id}/inspection', requirements: ['id' => self::UUID], methods: ['PUT'])]
    public function inspect(string $id, Request $request, #[CurrentUser] TokenUser $user): Response
    {
        if (strlen($request->getContent()) > 16384) {
            return $this->error('Request body is too large.', 413);
        }

        try {
            $items = $request->toArray()['lines'] ?? null;
            if (!is_array($items) || !array_is_list($items) || $items === [] || count($items) > 30) {
                throw new \InvalidArgumentException('Invalid inspection lines.');
            }

            $lines = [];
            foreach ($items as $item) {
                $lineId = $item['order_line_id'] ?? null;
                $received = $item['received_quantity'] ?? null;
                $accepted = $item['accepted_quantity'] ?? null;
                if (!is_string($lineId) || !Uuid::isValid($lineId) || !is_int($received) || !is_int($accepted)
                    || isset($lines[strtolower($lineId)])
                ) {
                    throw new \InvalidArgumentException('Invalid inspection line.');
                }

                $lines[strtolower($lineId)] = new InspectedReturnLine($received, $accepted);
            }

            $this->commands->handle(new InspectReturn(strtolower($id), $this->owner($user), new \DateTimeImmutable(), $lines));

            return new Response(status: 204);
        } catch (\InvalidArgumentException|JsonException) {
            return $this->error('Invalid return inspection.', 400);
        } catch (\OutOfBoundsException) {
            return $this->error('Return not found.', 404);
        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 409);
        } catch (StorageException) {
            return $this->error('Return service temporarily unavailable.', 503);
        }
    }

    #[Route('/returns/admin/requests/{id}/refund-allocation', requirements: ['id' => self::UUID], methods: ['PUT'])]
    public function allocateRefund(string $id, Request $request): Response
    {
        try {
            $id = strtolower($id);
            $return = $this->queries->ask(new GetAdminReturn($id));
            if ($return === null) {
                return $this->error('Return not found.', 404);
            }
            if ($return['status'] !== ReturnStatus::Inspected->value) {
                return $this->error('Only inspected returns can be allocated.', 409);
            }

            $command = $this->refundPricing->allocation($id, $return['order_id'], $request->headers->get('Authorization', ''));
            $this->commands->handle($command);

            return new Response(status: 204);
        } catch (\DomainException|\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 409);
        } catch (\OutOfBoundsException) {
            return $this->error('Return not found.', 404);
        } catch (OrderUnavailable|StorageException) {
            return $this->error('Refund allocation temporarily unavailable.', 503);
        }
    }

    #[Route('/returns/admin/requests/{id}/refund', requirements: ['id' => self::UUID], methods: ['PUT'])]
    public function executeRefund(string $id, Request $request): Response
    {
        try {
            $this->commands->handle(new ExecuteRefund(strtolower($id), $request->headers->get('Authorization', '')));

            return new Response(status: 204);
        } catch (\OutOfBoundsException) {
            return $this->error('Return not found.', 404);
        } catch (\DomainException|\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 409);
        } catch (OrderUnavailable|StorageException) {
            return $this->error('Refund confirmation unavailable. Retry the same return.', 503);
        }
    }

    private function owner(TokenUser $user): string
    {
        return hash('sha256', $user->issuer."\n".$user->subject);
    }

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['error' => $message], $status, ['Cache-Control' => 'private, no-store']);
    }
}
