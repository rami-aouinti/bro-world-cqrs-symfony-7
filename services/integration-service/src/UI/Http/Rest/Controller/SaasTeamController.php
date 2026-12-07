<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\TenantTeamReader;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final readonly class SaasTeamController
{
    public function __construct(private TenantTeamReader $reader,private bool $enabled=false) {}

    #[Route('/integration/saas/customer/organizations/{organizationId}/team',methods:['GET'])]
    public function team(string $organizationId,#[CurrentUser] TokenUser $user): JsonResponse
    {
        if (!$this->enabled) {
            throw new NotFoundHttpException();
        }
        return new JsonResponse($this->reader->summary($organizationId,$user->issuer,$user->subject),200,['Cache-Control'=>'private, no-store']);
    }
}
