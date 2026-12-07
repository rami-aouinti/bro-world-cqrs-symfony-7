<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\{TenantMemberDirectory,TenantRole};
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final readonly class SaasMemberController
{
    private const HEADERS=['Cache-Control'=>'private, no-store'];
    public function __construct(private TenantMemberDirectory $directory,private bool $readEnabled=false,private bool $writeEnabled=false) {}

    #[Route('/integration/saas/customer/organizations/{organizationId}/members',methods:['GET'])]
    public function list(string $organizationId,Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        if (!$this->readEnabled) { throw new NotFoundHttpException(); }
        $offset=filter_var($request->query->get('offset','0'),FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>10000]]);
        if ($offset===false||!\Ramsey\Uuid\Uuid::isValid($organizationId)) { return new JsonResponse(['error'=>'Invalid member request.'],400,self::HEADERS); }
        return new JsonResponse($this->directory->list($organizationId,$user->issuer,$user->subject,$offset)+['writes_enabled'=>$this->writeEnabled],200,self::HEADERS);
    }

    #[Route('/integration/saas/customer/organizations/{organizationId}/members/{memberId}',methods:['PATCH','DELETE'])]
    public function mutate(string $organizationId,string $memberId,Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        if (!$this->readEnabled||!$this->writeEnabled) { throw new NotFoundHttpException(); }
        $role=null;
        if ($request->isMethod('PATCH')) {
            if ($request->getContentTypeFormat()!=='json'||strlen($request->getContent())>256) {
                return new JsonResponse(['error'=>'Invalid role.'],400,self::HEADERS);
            }
            try {
                $body=json_decode($request->getContent(),true,4,JSON_THROW_ON_ERROR);
                $role=is_array($body)&&array_keys($body)===['role']&&is_string($body['role'])?TenantRole::tryFrom($body['role']):null;
            } catch (\JsonException) {}
            if ($role===null||$role===TenantRole::Owner) { return new JsonResponse(['error'=>'Invalid role.'],400,self::HEADERS); }
        }
        $changed=$this->directory->mutate($organizationId,$user->issuer,$user->subject,$memberId,$role,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
        return new JsonResponse(['changed'=>$changed],200,self::HEADERS);
    }
}
