<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Marketing\Application\MarketingIntelligenceQuery;
use App\Marketing\Domain\CampaignMetrics;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class MarketingIntelligenceController
{
    public function __construct(private MarketingIntelligenceQuery $query)
    {
    }

    #[Route('/marketing/admin/intelligence', methods: ['GET'])]
    public function overview(Request $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];

        try {
            $days = CampaignMetrics::period($request->query->get('days', '30'));
            $page = $request->query->getInt('page', 1);
            $sort = $request->query->getString('sort', 'clicks');
            $status = $request->query->getString('status', '');

            return new JsonResponse(
                $this->query->overview($days, $page, $sort, $status === '' ? null : $status),
                200,
                $headers
            );
        } catch (\InvalidArgumentException|BadRequestException) {
            return new JsonResponse(['error' => 'Invalid intelligence request'], 400, $headers);
        }
    }
}
