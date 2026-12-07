<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Notification\Infrastructure\DeliveryMonitoring;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class DeliveryMonitoringController
{
    private const HEADERS = ['Cache-Control'=>'private, no-store'];

    public function __construct(private DeliveryMonitoring $monitoring)
    {
    }

    #[Route('/notifications/operations/overview', methods: ['GET'])]
    public function overview(): JsonResponse
    {
        try {
            return new JsonResponse($this->monitoring->overview(), 200, self::HEADERS);
        } catch (Exception) {
            return new JsonResponse(['error'=>'Notification monitoring unavailable'], 503, self::HEADERS);
        }
    }


    #[Route('/notifications/operations/analytics', methods: ['GET'])]
    public function analytics(\Symfony\Component\HttpFoundation\Request $request): JsonResponse
    {
        try {
            return new JsonResponse($this->monitoring->analytics($request->query->getInt('hours', 24)), 200, self::HEADERS);
        } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\BadRequestException) {
            return new JsonResponse(['error'=>'Invalid analytics period'], 400, self::HEADERS);
        } catch (Exception) {
            return new JsonResponse(['error'=>'Notification monitoring unavailable'], 503, self::HEADERS);
        }
    }

    #[Route('/notifications/operations/{id}/timeline', methods: ['GET'])]
    public function timeline(string $id): JsonResponse
    {
        try {
            $result = $this->monitoring->timeline($id);
            return new JsonResponse($result ?? ['error'=>'Notification not found'], $result === null ? 404 : 200, self::HEADERS);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invalid notification reference'], 400, self::HEADERS);
        } catch (Exception) {
            return new JsonResponse(['error'=>'Notification monitoring unavailable'], 503, self::HEADERS);
        }
    }
}
