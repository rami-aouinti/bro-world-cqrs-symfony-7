<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\{TenantSyncScheduleStore,SaasConnectorConfiguration};
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[Route('/integration/saas/customer/organizations/{organizationId}/connector-drafts/{draftId}/sync-schedule')]
final readonly class SaasSyncScheduleController
{
    private const HEADERS=['Cache-Control'=>'private, no-store'];
    private SaasConnectorConfiguration $configuration;

    public function __construct(private TenantSyncScheduleStore $store,private bool $readEnabled,private bool $syncEnabled,private bool $schedulerEnabled,#[\SensitiveParameter] string $key,string $allowedHosts,#[\SensitiveParameter] string $platformKey)
    {
        $this->configuration=new SaasConnectorConfiguration($key,$allowedHosts,$platformKey);
    }

    #[Route('',methods:['GET'])]
    public function read(string $organizationId,string $draftId,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        $state=$this->store->read($organizationId,$user->issuer,$user->subject,$draftId);
        return new JsonResponse($state+['write_enabled'=>$this->canWrite(),'intervals'=>TenantSyncScheduleStore::INTERVALS],200,self::HEADERS);
    }

    #[Route('',methods:['PUT'])]
    public function save(string $organizationId,string $draftId,Request $request,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        if (!$this->canWrite()) throw new NotFoundHttpException();
        if ($request->getContentTypeFormat()!=='json'||strlen($request->getContent())>1024) return $this->error('Invalid schedule.',400);
        try {
            $input=json_decode($request->getContent(),true,4,JSON_THROW_ON_ERROR);
            if (!is_array($input)||count($input)!==2||!is_int($input['interval_minutes']??null)||!is_bool($input['enabled']??null)) return $this->error('Invalid schedule.',400);
            $this->store->save($organizationId,$user->issuer,$user->subject,$draftId,$input['interval_minutes'],$input['enabled']);
            return new JsonResponse(['changed'=>true],200,self::HEADERS);
        } catch (AccessDeniedException) {
            return $this->error('Schedule unavailable.',403);
        } catch (\JsonException|\InvalidArgumentException) {
            return $this->error('Invalid schedule.',400);
        } catch (\DomainException) {
            return $this->error('Complete a full synchronization before enabling scheduling.',409);
        } catch (\Throwable) {
            return $this->error('Schedule unavailable.',503);
        }
    }

    private function canWrite(): bool
    {
        return $this->syncEnabled&&$this->schedulerEnabled&&$this->configuration->ready();
    }

    private function identity(?TokenUser $user): TokenUser
    {
        if (!$this->readEnabled) throw new NotFoundHttpException();
        if ($user===null) throw new AccessDeniedException('Authentication required.');
        return $user;
    }

    private function error(string $message,int $status): JsonResponse
    {
        return new JsonResponse(['error'=>$message],$status,self::HEADERS);
    }
}
