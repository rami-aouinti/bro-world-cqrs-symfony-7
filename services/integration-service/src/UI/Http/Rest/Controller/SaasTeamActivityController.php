<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\TenantTeamActivityReader;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final readonly class SaasTeamActivityController
{
    public function __construct(private TenantTeamActivityReader $reader,private bool $enabled=false,private bool $invitationWritesEnabled=false,private bool $invitationIssueEnabled=false) {}

    #[Route('/integration/saas/customer/organizations/{organizationId}/team/activity',methods:['GET'])]
    public function activity(string $organizationId,#[CurrentUser] TokenUser $user): JsonResponse
    {
        if (!$this->enabled) {
            throw new NotFoundHttpException();
        }
        return new JsonResponse($this->reader->recent($organizationId,$user->issuer,$user->subject,new \DateTimeImmutable('now',new \DateTimeZone('UTC')))+['invitation_writes_enabled'=>$this->invitationWritesEnabled,'invitation_issue_enabled'=>$this->invitationIssueEnabled&&$this->invitationWritesEnabled],200,['Cache-Control'=>'private, no-store']);
    }
}
