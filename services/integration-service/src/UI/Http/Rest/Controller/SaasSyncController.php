<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\{TenantSyncJobStore,TenantSyncReader,SaasConnectorConfiguration,TenantSyncJobManager};
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[Route('/integration/saas/customer/organizations/{organizationId}/connector-drafts/{draftId}/sync-jobs')]
final readonly class SaasSyncController
{
    private const HEADERS=['Cache-Control'=>'private, no-store'];
    private SaasConnectorConfiguration $configuration;

    public function __construct(private TenantSyncJobStore $jobs,private TenantSyncReader $reader,private TenantSyncJobManager $manager,private bool $readEnabled,private bool $writeEnabled,#[\SensitiveParameter] string $key,string $allowedHosts,#[\SensitiveParameter] string $platformKey)
    {
        $this->configuration=new SaasConnectorConfiguration($key,$allowedHosts,$platformKey);
    }

    #[Route('',methods:['POST'])]
    public function start(string $organizationId,string $draftId,Request $request,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        if (!$this->writeEnabled) throw new NotFoundHttpException();
        if (!$this->configuration->ready()) return $this->error('Synchronization unavailable.',503);
        if ($request->getContentTypeFormat()!=='json'||strlen($request->getContent())>1024) return $this->error('Invalid synchronization request.',400);
        try {
            $input=json_decode($request->getContent(),true,4,JSON_THROW_ON_ERROR);
            if (!is_array($input)||array_keys($input)!==['mode']||$input['mode']!=='full') return $this->error('Unsupported synchronization mode.',400);
            $id=$this->jobs->enqueue($organizationId,$user->issuer,$user->subject,$draftId,'full');
            return new JsonResponse(['id'=>$id,'status'=>'queued'],202,self::HEADERS);
        } catch (AccessDeniedException) {
            return $this->error('Synchronization unavailable.',403);
        } catch (\JsonException|\InvalidArgumentException) {
            return $this->error('Invalid synchronization request.',400);
        } catch (\DomainException) {
            return $this->error('Synchronization admission requirements are not met.',409);
        } catch (\Throwable) {
            return $this->error('Synchronization unavailable.',503);
        }
    }

    #[Route('',methods:['GET'])]
    public function list(string $organizationId,string $draftId,Request $request,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        return new JsonResponse(['items'=>$this->reader->jobs($organizationId,$user->issuer,$user->subject,$draftId,$request->query->getInt('offset',0)),'start_enabled'=>$this->writeEnabled&&$this->configuration->ready(),'cancel_enabled'=>$this->writeEnabled],200,self::HEADERS);
    }

    #[Route('/{jobId}',methods:['GET'])]
    public function detail(string $organizationId,string $draftId,string $jobId,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        return new JsonResponse($this->reader->detail($organizationId,$user->issuer,$user->subject,$draftId,$jobId),200,self::HEADERS);
    }

    #[Route('/{jobId}/products',methods:['GET'])]
    public function products(string $organizationId,string $draftId,string $jobId,Request $request,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        return new JsonResponse(['items'=>$this->reader->products($organizationId,$user->issuer,$user->subject,$draftId,$jobId,$request->query->getInt('offset',0))],200,self::HEADERS);
    }

    #[Route('/{jobId}/audit',methods:['GET'])]
    public function audit(string $organizationId,string $draftId,string $jobId,Request $request,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        return new JsonResponse(['items'=>$this->reader->audit($organizationId,$user->issuer,$user->subject,$draftId,$jobId,$request->query->getInt('offset',0))],200,self::HEADERS);
    }

    #[Route('/{jobId}/retries',methods:['GET'])]
    public function retries(string $organizationId,string $draftId,string $jobId,Request $request,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        return new JsonResponse(['items'=>$this->reader->retries($organizationId,$user->issuer,$user->subject,$draftId,$jobId,$request->query->getInt('offset',0))],200,self::HEADERS);
    }

    #[Route('/{jobId}/retry',methods:['POST'])]
    public function retry(string $organizationId,string $draftId,string $jobId,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        if (!$this->writeEnabled) throw new NotFoundHttpException();
        if (!$this->configuration->ready()) return $this->error('Synchronization unavailable.',503);
        try {
            $id=$this->manager->retry($organizationId,$user->issuer,$user->subject,$draftId,$jobId);
            return new JsonResponse(['id'=>$id,'status'=>'queued'],202,self::HEADERS);
        } catch (AccessDeniedException) {
            return $this->error('Synchronization unavailable.',403);
        } catch (\DomainException) {
            return $this->error('Retry requirements are not met.',409);
        } catch (\Throwable) {
            return $this->error('Synchronization unavailable.',503);
        }
    }

    #[Route('/{jobId}/cancel',methods:['POST'])]
    public function cancel(string $organizationId,string $draftId,string $jobId,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        if (!$this->writeEnabled) throw new NotFoundHttpException();
        try {
            $this->manager->cancel($organizationId,$user->issuer,$user->subject,$draftId,$jobId);
            return new JsonResponse(['id'=>$jobId,'status'=>'cancelled'],200,self::HEADERS);
        } catch (AccessDeniedException) {
            return $this->error('Synchronization unavailable.',403);
        } catch (\DomainException) {
            return $this->error('Job cannot be cancelled.',409);
        } catch (\Throwable) {
            return $this->error('Synchronization unavailable.',503);
        }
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
