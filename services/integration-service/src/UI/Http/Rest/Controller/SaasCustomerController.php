<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\TenantWorkspaceReader;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final readonly class SaasCustomerController
{
    public function __construct(private TenantWorkspaceReader $reader,private bool $enabled=false) {}

    #[Route('/integration/saas/customer/organizations',methods:['GET'])]
    public function organizations(#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $identity=$this->identity($user);
        return new JsonResponse(['items'=>$this->reader->organizations($identity->issuer,$identity->subject)],200,['Cache-Control'=>'private, no-store']);
    }

    #[Route('/integration/saas/customer/organizations/{organizationId}/workspace',methods:['GET'])]
    public function workspace(string $organizationId,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $identity=$this->identity($user);
        return new JsonResponse($this->reader->workspace($organizationId,$identity->issuer,$identity->subject,new \DateTimeImmutable('now',new \DateTimeZone('UTC'))),200,['Cache-Control'=>'private, no-store']);
    }

    private function identity(?TokenUser $user): TokenUser
    {
        if (!$this->enabled) {
            throw new NotFoundHttpException();
        }
        if ($user===null) {
            throw new AccessDeniedException('Authentication required.');
        }
        return $user;
    }
}
