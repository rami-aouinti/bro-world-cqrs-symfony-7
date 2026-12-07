<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Notification\Infrastructure\SmsOperationsReader;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class SmsOperationsController
{
    public function __construct(private SmsOperationsReader $reader)
    {
    }

    #[Route('/notifications/operations/sms/attempts', methods: ['GET'])]
    public function attempts(Request $request): JsonResponse
    {
        return $this->respond($request, false);
    }

    #[Route('/notifications/operations/sms/inbox', methods: ['GET'])]
    public function inbox(Request $request): JsonResponse
    {
        return $this->respond($request, true);
    }

    #[Route('/notifications/operations/sms/attempts/{id}/{attempt}', requirements: ['attempt'=>'[1-9][0-9]{0,9}'], methods: ['GET'])]
    public function detail(string $id, string $attempt): JsonResponse
    {
        $headers = ['Cache-Control'=>'private, no-store'];
        try {
            $result = $this->reader->detail($id, (int) $attempt);
            return new JsonResponse($result ?? ['error'=>'SMS attempt not found'], $result === null ? 404 : 200, $headers);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invalid SMS attempt identity'],400,$headers);
        } catch (Exception) {
            return new JsonResponse(['error'=>'SMS operations unavailable'],503,$headers);
        }
    }

    private function respond(Request $request, bool $inbox): JsonResponse
    {
        $headers = ['Cache-Control'=>'private, no-store'];
        try {
            $page = $request->query->getInt('page',1);
            $provider = $request->query->getString('provider');
            $status = $request->query->getString('status');
            $result = $inbox ? $this->reader->inbox($page,$status,$provider) : $this->reader->attempts($page,$status,$provider);
            return new JsonResponse($result,200,$headers);
        } catch (\InvalidArgumentException|BadRequestException) {
            return new JsonResponse(['error'=>'Invalid SMS operations filters'],400,$headers);
        } catch (Exception) {
            return new JsonResponse(['error'=>'SMS operations unavailable'],503,$headers);
        }
    }
}
