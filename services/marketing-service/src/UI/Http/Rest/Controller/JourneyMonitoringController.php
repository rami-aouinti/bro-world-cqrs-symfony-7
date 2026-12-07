<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Marketing\Infrastructure\JourneyInboxReadModel;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class JourneyMonitoringController
{
    public function __construct(private JourneyInboxReadModel $inbox)
    {
    }

    #[Route('/marketing/admin/journeys/monitoring', methods: ['GET'])]
    public function overview(): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        try {
            return new JsonResponse($this->inbox->overview(), 200, $headers);
        } catch (Exception) {
            return new JsonResponse(['error' => 'Journey monitoring unavailable'], 503, $headers);
        }
    }
}
