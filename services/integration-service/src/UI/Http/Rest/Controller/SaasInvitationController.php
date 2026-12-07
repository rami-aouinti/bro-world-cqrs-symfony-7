<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\TenantInvitationManager;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final readonly class SaasInvitationController
{
    private const HEADERS=['Cache-Control'=>'private, no-store'];
    public function __construct(private TenantInvitationManager $manager,private bool $enabled=false) {}

    #[Route('/integration/saas/customer/organizations/{organizationId}/invitations/accept',methods:['POST'])]
    public function accept(string $organizationId,Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        $this->checkEnabled();
        if ($request->getContentTypeFormat()!=='json'||strlen($request->getContent())>512) {
            return new JsonResponse(['error'=>'Invalid invitation request.'],400,self::HEADERS);
        }
        try {
            $body=json_decode($request->getContent(),true,4,JSON_THROW_ON_ERROR);
            if (!is_array($body)||array_keys($body)!==['token']||!is_string($body['token'])) {
                throw new \InvalidArgumentException('Invalid invitation.');
            }
            $this->manager->accept($organizationId,$user->issuer,$user->subject,$body['token'],$this->now());
        } catch (\JsonException|\InvalidArgumentException|AccessDeniedException) {
            return new JsonResponse(['error'=>'Invitation unavailable.'],403,self::HEADERS);
        }
        return new JsonResponse(['status'=>'accepted'],200,self::HEADERS);
    }

    #[Route('/integration/saas/customer/organizations/{organizationId}/invitations/{invitationId}/revoke',methods:['POST'])]
    public function revoke(string $organizationId,string $invitationId,#[CurrentUser] TokenUser $user): JsonResponse
    {
        $this->checkEnabled();
        $this->manager->revoke($organizationId,$user->issuer,$user->subject,$invitationId,$this->now());
        return new JsonResponse(null,204,self::HEADERS);
    }

    private function checkEnabled(): void
    {
        if (!$this->enabled) {
            throw new NotFoundHttpException();
        }
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
    }
}
