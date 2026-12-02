<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Billing\Application\Document\GetInvoicePdf;
use App\Billing\Application\Document\RequestInvoiceEmail;
use App\Billing\Application\Invoice\GetInvoice;
use App\Billing\Application\Invoice\InvoiceConflict;
use App\Billing\Application\Invoice\IssueInvoice;
use App\Billing\Application\Invoice\ListInvoices;
use App\Billing\Application\Invoice\ListAdminInvoices;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Billing\Domain\Invoice\InvoiceSnapshot;
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Application\Query\QueryBusInterface;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Exception\RetryableException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class InvoiceController
{
    private const UUID = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

    public function __construct(private CommandBusInterface $commands, private QueryBusInterface $queries)
    {
    }

    #[Route('/billing/admin/invoices/{id}', requirements: ['id' => self::UUID], methods: ['PUT'])]
    public function issue(string $id, Request $request): JsonResponse
    {
        if (strlen($request->getContent()) > 262144) {
            return $this->response(['error' => 'Invoice snapshot is too large'], 413);
        }

        try {
            $snapshot = InvoiceSnapshot::fromArray($id, $request->toArray());
            $this->commands->handle(new IssueInvoice($snapshot));

            return $this->response($this->queries->ask(new GetInvoice($snapshot->orderId, null)));
        } catch (JsonException) {
            return $this->response(['error' => 'Invalid JSON snapshot'], 400);
        } catch (\InvalidArgumentException $exception) {
            return $this->response(['error' => $exception->getMessage()], 400);
        } catch (InvoiceConflict $exception) {
            return $this->response(['error' => $exception->getMessage()], 409);
        } catch (RetryableException) {
            return $this->response(['error' => 'Retry this invoice request'], 503);
        }
    }

    #[Route('/billing/invoices/{id}', requirements: ['id' => self::UUID], methods: ['GET'])]
    public function get(string $id, #[CurrentUser] TokenUser $user): JsonResponse
    {
        $invoice = $this->queries->ask(new GetInvoice(strtolower($id), $this->ownerHash($user)));

        return $invoice === null
            ? $this->response(['error' => 'Invoice not found'], 404)
            : $this->response($invoice);
    }

    #[Route('/billing/invoices', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        $before = $request->query->get('before');
        if ($before !== null && (!is_string($before) || !Uuid::isValid($before))) {
            return $this->response(['error' => 'Invalid pagination cursor'], 400);
        }

        $items = $this->queries->ask(new ListInvoices($this->ownerHash($user), $before === null ? null : strtolower($before)));

        return $this->response([
            'items' => array_slice($items, 0, 25),
            'next_before' => count($items) > 25 ? $items[24]->id : null,
        ]);
    }

    #[Route('/billing/admin/invoices', methods: ['GET'])]
    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    public function adminList(Request $request): JsonResponse
    {
        $before = $request->query->get('before');
        $number = $request->query->get('number', '');
        $ready = $request->query->get('ready', '');
        if (($before !== null && (!is_string($before) || !Uuid::isValid($before)))
            || !is_string($number) || !preg_match('/^[A-Za-z0-9-]{0,32}$/D', $number)
            || !in_array($ready, ['', 'yes', 'no'], true)) {
            return $this->response(['error' => 'Invalid invoice filter'], 400);
        }
        $items = $this->queries->ask(new ListAdminInvoices($before, $ready === '' ? null : $ready === 'yes', $number));
        return $this->response(['items'=>array_slice($items,0,25),'next_before'=>count($items)>25?$items[24]->id:null]);
    }

    #[Route('/billing/admin/invoices/{id}', requirements: ['id' => self::UUID], methods: ['GET'])]
    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    public function adminGet(string $id): JsonResponse
    {
        $invoice=$this->queries->ask(new GetInvoice(strtolower($id),null));
        return $invoice===null?$this->response(['error'=>'Invoice not found'],404):$this->response($invoice);
    }

    #[Route('/billing/admin/invoices/{id}/pdf', requirements: ['id' => self::UUID], methods: ['GET'])]
    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    public function adminDownload(string $id): Response
    {
        return $this->pdfResponse(strtolower($id),null);
    }

    #[Route('/billing/invoices/{id}/pdf', requirements: ['id' => self::UUID], methods: ['GET'])]
    public function download(string $id, #[CurrentUser] TokenUser $user): Response
    {
        return $this->pdfResponse(strtolower($id),$this->ownerHash($user));
    }

    private function pdfResponse(string $id, ?string $owner): Response
    {
        try {
            $document = $this->queries->ask(new GetInvoicePdf($id, $owner));
        } catch (\RuntimeException) {
            return $this->response(['error' => 'Invoice PDF is temporarily unavailable'], 503);
        }
        if ($document === null) {
            return $this->response(['error' => 'Invoice not found'], 404);
        }
        if ($document['pdf'] === null) {
            $response = $this->response(['error' => 'Invoice PDF is pending'], 503);
            $response->headers->set('Retry-After', '60');

            return $response;
        }

        $response = new Response($document['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->headers->set(
            'Content-Disposition',
            $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $document['number'].'.pdf'),
        );

        return $response;
    }

    #[Route('/billing/invoices/{id}/email', requirements: ['id' => self::UUID], methods: ['POST'])]
    public function email(string $id, #[CurrentUser] TokenUser $user): JsonResponse
    {
        if ($user->email === null || strlen($user->email) > 254 || !filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return $this->response(['error' => 'A verified email address is required'], 422);
        }

        try {
            $this->commands->handle(new RequestInvoiceEmail(strtolower($id), $this->ownerHash($user), $user->email));

            return $this->response(['accepted' => true], 202);
        } catch (\OutOfBoundsException) {
            return $this->response(['error' => 'Invoice not found'], 404);
        } catch (\DomainException) {
            return $this->response(['error' => 'Invoice PDF is pending'], 409);
        }
    }

    private function ownerHash(TokenUser $user): string
    {
        return hash('sha256', $user->issuer."\n".$user->subject);
    }

    private function response(mixed $data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status, ['Cache-Control' => 'private, no-store']);
    }
}
