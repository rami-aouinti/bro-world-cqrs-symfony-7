<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Billing\Application\CreditNote\GetCreditNote;
use App\Billing\Application\CreditNote\GetCreditOverview;
use App\Billing\Application\CreditNote\IssueCreditNote;
use App\Billing\Infrastructure\CreditNote\ReturnsRefundLookup;
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Application\Query\QueryBusInterface;
use BroWorld\Core\Security\TokenUser;
use Ramsey\Uuid\Uuid;
use Doctrine\DBAL\Exception\RetryableException;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class CreditNoteController
{
    private const UUID = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

    public function __construct(
        private CommandBusInterface $commands,
        private QueryBusInterface $queries,
        private ReturnsRefundLookup $refunds,
    ) {
    }

    #[Route('/billing/admin/invoices/{invoiceId}/credit-notes', requirements: ['invoiceId'=>self::UUID], methods: ['GET'])]
    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    public function overview(string $invoiceId, Request $request): JsonResponse
    {
        $before=$request->query->get('before');
        if($before!==null&&(!is_string($before)||!Uuid::isValid($before)))return $this->response(['error'=>'Invalid pagination cursor'],400);
        $result=$this->queries->ask(new GetCreditOverview(strtolower($invoiceId),$before===null?null:strtolower($before)));
        return $result===null?$this->response(['error'=>'Invoice not found'],404):$this->response($result);
    }

    #[Route('/billing/admin/invoices/{invoiceId}/credit-notes/{id}', requirements: [
        'invoiceId' => self::UUID, 'id' => self::UUID,
    ], methods: ['PUT'])]
    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    public function issue(string $invoiceId, string $id, Request $request): JsonResponse
    {
        return $this->process($invoiceId, $id, $request, null);
    }

    #[Route('/billing/admin/invoices/{invoiceId}/return-credits/{returnId}', requirements: [
        'invoiceId' => self::UUID, 'returnId' => self::UUID,
    ], methods: ['PUT'])]
    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    public function issueForReturn(string $invoiceId, string $returnId, Request $request): JsonResponse
    {
        $returnId = strtolower($returnId);
        $id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:billing:return-credit:'.$returnId)->toString();

        return $this->process($invoiceId, $id, $request, $returnId);
    }

    private function process(string $invoiceId, string $id, Request $request, ?string $returnId): JsonResponse
    {
        if (strlen($request->getContent()) > 32768) {
            return $this->response(['error' => 'Credit note request is too large'], 413);
        }

        try {
            $payload = $request->toArray();
            $refund = $returnId === null ? null : $this->refunds->find(
                strtolower($invoiceId), $returnId, $request->headers->get('Authorization', ''),
            );
            $command = IssueCreditNote::fromArray($invoiceId, $id, $payload, $refund);
            $this->commands->handle($command);

            return $this->response($this->queries->ask(new GetCreditNote($command->invoiceId, $command->id, null)));
        } catch (JsonException) {
            return $this->response(['error' => 'Invalid credit note JSON'], 400);
        } catch (\InvalidArgumentException $exception) {
            return $this->response(['error' => $exception->getMessage()], 400);
        } catch (\OutOfBoundsException $exception) {
            return $this->response(['error' => $exception->getMessage()], 404);
        } catch (\DomainException $exception) {
            return $this->response(['error' => $exception->getMessage()], 409);
        } catch (RetryableException) {
            return $this->response(['error' => 'Retry this credit note request'], 503);
        } catch (\RuntimeException) {
            return $this->response(['error' => 'Credit note temporarily unavailable'], 503);
        }
    }

    #[Route('/billing/invoices/{invoiceId}/credit-notes/{id}', requirements: [
        'invoiceId' => self::UUID, 'id' => self::UUID,
    ], methods: ['GET'])]
    public function get(string $invoiceId, string $id, #[CurrentUser] TokenUser $user): JsonResponse
    {
        $owner = hash('sha256', $user->issuer."\n".$user->subject);
        $credit = $this->queries->ask(new GetCreditNote(strtolower($invoiceId), strtolower($id), $owner));

        return $credit === null ? $this->response(['error' => 'Credit note not found'], 404) : $this->response($credit);
    }

    private function response(mixed $data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status, ['Cache-Control' => 'private, no-store']);
    }
}
