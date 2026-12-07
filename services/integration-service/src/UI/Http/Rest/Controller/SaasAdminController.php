<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\SaasAdminOverview;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class SaasAdminController
{
    public function __construct(private SaasAdminOverview $overview) {}

    #[Route('/integration/admin/saas/overview', methods:['GET'])]
    public function overview(): JsonResponse
    {
        return new JsonResponse($this->overview->overview(),200,['Cache-Control'=>'no-store']);
    }

    #[Route('/integration/admin/saas/organizations', methods:['GET'])]
    public function organizations(Request $request): JsonResponse
    {
        return new JsonResponse($this->overview->organizations($request->query->getInt('limit',25),$request->query->getInt('offset',0)),200,['Cache-Control'=>'no-store']);
    }
}
