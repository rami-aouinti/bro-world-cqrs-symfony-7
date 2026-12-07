<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Notification\Infrastructure\SmsGovernanceMetrics;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class SmsGovernanceController
{
    public function __construct(private SmsGovernanceMetrics $metrics)
    {
    }

    #[Route('/notifications/operations/sms/governance', methods: ['GET'])]
    public function overview(): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        try {
            return new JsonResponse($this->metrics->snapshot(), 200, $headers);
        } catch (Exception) {
            return new JsonResponse(['error' => 'SMS governance unavailable'], 503, $headers);
        }
    }
}
