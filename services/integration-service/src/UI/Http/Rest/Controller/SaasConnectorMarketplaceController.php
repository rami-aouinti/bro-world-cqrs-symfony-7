<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\TenantConnectorMarketplace;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final readonly class SaasConnectorMarketplaceController
{
    public function __construct(private TenantConnectorMarketplace $marketplace,private bool $enabled=false) {}

    #[Route('/integration/saas/customer/organizations/{organizationId}/connectors',methods:['GET'])]
    public function catalog(string $organizationId,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        if (!$this->enabled) {
            throw new NotFoundHttpException();
        }
        if ($user===null) {
            throw new AccessDeniedException('Authentication required.');
        }
        return new JsonResponse($this->marketplace->catalog($organizationId,$user->issuer,$user->subject),200,['Cache-Control'=>'private, no-store']);
    }
}
