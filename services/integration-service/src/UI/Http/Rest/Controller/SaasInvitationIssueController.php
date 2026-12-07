<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\{DirectoryInvitationService,TenantInvitationManager,TenantRole};
use App\Integration\Infrastructure\Security\KeycloakInvitationDirectory;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final readonly class SaasInvitationIssueController
{
    private const HEADERS=['Cache-Control'=>'private, no-store'];
    public function __construct(private Connection $db,private TenantInvitationManager $manager,private bool $enabled,private string $issuer,private string $clientId,#[\SensitiveParameter] private string $clientSecret) {}

    #[Route('/integration/saas/customer/organizations/{organizationId}/invitations/issue',methods:['POST'])]
    public function issue(string $organizationId,Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        if (!$this->enabled) {
            throw new NotFoundHttpException();
        }
        if ($request->getContentTypeFormat()!=='json'||strlen($request->getContent())>1024) {
            return new JsonResponse(['error'=>'Invalid invitation request.'],400,self::HEADERS);
        }
        try {
            $body=json_decode($request->getContent(),true,4,JSON_THROW_ON_ERROR);
            if (!is_array($body)||count($body)!==2||!is_string($body['email']??null)||!is_string($body['role']??null)) {
                throw new \InvalidArgumentException('Invalid invitation.');
            }
            $role=TenantRole::tryFrom($body['role']);
            if ($role===null||$role===TenantRole::Owner) {
                throw new \InvalidArgumentException('Invalid invitation.');
            }
        } catch (\JsonException|\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invalid invitation request.'],400,self::HEADERS);
        }
        try {
            $directory=new KeycloakInvitationDirectory($this->issuer,$this->clientId,$this->clientSecret);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invitation service unavailable.'],503,self::HEADERS);
        }
        try {
            $result=(new DirectoryInvitationService($this->db,$directory,$this->manager))->issue($organizationId,$user->issuer,$user->subject,$body['email'],$role,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
        } catch (AccessDeniedException|\DomainException|\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invitation unavailable.'],403,self::HEADERS);
        } catch (\RuntimeException) {
            return new JsonResponse(['error'=>'Invitation service unavailable.'],503,self::HEADERS);
        }
        // One-time code for manual secure delivery. Never include it in a URL.
        return new JsonResponse($result+['delivery'=>'manual'],201,self::HEADERS);
    }
}
