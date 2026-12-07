<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class DeploymentController
{
    #[Route('/configuration/admin/deployments', methods: ['GET'])]
    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    public function report(): JsonResponse
    {
        $headers = ['Cache-Control' => 'no-store'];
        $path = '/var/lib/bro-world-deployment/deployment-report.json';
        $raw = @file_get_contents($path, false, null, 0, 2097153);
        if ($raw === false || strlen($raw) > 2097152) {
            return new JsonResponse(['error' => 'Deployment snapshot unavailable'], 503, $headers);
        }
        try {
            $data = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($data) || ($data['schema'] ?? null) !== 1 || !is_string($data['generated_at'] ?? null)) {
                throw new \RuntimeException('Invalid snapshot');
            }
            $generated = new \DateTimeImmutable($data['generated_at']);
            $age = time() - $generated->getTimestamp();
            $data['stale'] = $age > 600 || $age < -60;
            return new JsonResponse($data, 200, $headers);
        } catch (\Exception) {
            return new JsonResponse(['error' => 'Deployment snapshot invalid'], 503, $headers);
        }
    }
}
