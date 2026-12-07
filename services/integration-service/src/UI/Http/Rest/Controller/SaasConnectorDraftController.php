<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\{ConnectionQuotaExceeded,ConnectorDiagnosticLimitExceeded,EntitlementService,SaasConnectorConfiguration,TenantConnectorDiagnosticAttempts,TenantConnectorDiagnostics,TenantConnectorDraftReader,TenantConnectorDraftStore,TenantShopwareDraftTester,TenantConnectorLifecycle};
use App\Integration\Infrastructure\Connector\{ShopwareConnectionTester,ShopwareReadPermissionProbe};
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final readonly class SaasConnectorDraftController
{
    private const HEADERS=['Cache-Control'=>'private, no-store'];
    private SaasConnectorConfiguration $configuration;

    public function __construct(private Connection $db,private EntitlementService $entitlements,private TenantConnectorDraftReader $reader,private TenantConnectorDiagnosticAttempts $attempts,private bool $readEnabled,private bool $writeEnabled,private bool $testEnabled,#[\SensitiveParameter] string $key,string $allowedHosts,#[\SensitiveParameter] string $platformKey,private bool $lifecycleEnabled=false)
    {
        $this->configuration=new SaasConnectorConfiguration($key,$allowedHosts,$platformKey);
    }

    #[Route('/integration/saas/customer/organizations/{organizationId}/connector-drafts',methods:['GET'])]
    public function list(string $organizationId,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        return new JsonResponse(['items'=>$this->reader->list($organizationId,$user->issuer,$user->subject),'create_enabled'=>$this->writeEnabled&&$this->configuration->ready(),'test_enabled'=>$this->testEnabled&&$this->configuration->ready(),'lifecycle_enabled'=>$this->lifecycleEnabled&&$this->configuration->ready(),'can_synchronize'=>false],200,self::HEADERS);
    }

    #[Route('/integration/saas/customer/organizations/{organizationId}/connector-drafts',methods:['POST'])]
    public function create(string $organizationId,Request $request,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        if (!$this->writeEnabled) throw new NotFoundHttpException();
        if (!$this->configuration->ready()) return $this->error('Connector configuration unavailable.',503);
        if ($request->getContentTypeFormat()!=='json'||strlen($request->getContent())>16384) return $this->error('Invalid configuration.',400);
        try {
            $input=json_decode($request->getContent(),true,8,JSON_THROW_ON_ERROR);
            if (!is_array($input)) return $this->error('Invalid configuration.',400);
            $store=new TenantConnectorDraftStore($this->db,$this->entitlements,$this->configuration->vault(),$this->configuration->policy());
            $result=$store->create($organizationId,$user->issuer,$user->subject,$input);
            return new JsonResponse($result,201,self::HEADERS);
        } catch (AccessDeniedException) {
            return $this->error('Connector unavailable.',403);
        } catch (ConnectionQuotaExceeded) {
            return $this->error('Connection quota exceeded.',409);
        } catch (\JsonException|\InvalidArgumentException) {
            return $this->error('Invalid configuration.',400);
        } catch (\Throwable) {
            return $this->error('Connector configuration unavailable.',503);
        }
    }

    #[Route('/integration/saas/customer/organizations/{organizationId}/connector-drafts/{draftId}/test',methods:['POST'])]
    public function test(string $organizationId,string $draftId,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        if (!$this->testEnabled) throw new NotFoundHttpException();
        if (!$this->configuration->ready()) return $this->error('Connector diagnostics unavailable.',503);
        try {
            $policy=$this->configuration->policy();
            $tester=new TenantShopwareDraftTester($this->db,$this->entitlements,$this->configuration->vault(),$policy,new ShopwareConnectionTester($policy),new ShopwareReadPermissionProbe($policy));
            $result=(new TenantConnectorDiagnostics($this->attempts,$tester))->run($organizationId,$user->issuer,$user->subject,$draftId);
            return new JsonResponse($result,200,self::HEADERS);
        } catch (AccessDeniedException) {
            return $this->error('Connector unavailable.',403);
        } catch (ConnectorDiagnosticLimitExceeded) {
            return $this->error('Diagnostic request limit reached.',429);
        } catch (\Throwable) {
            return $this->error('Connector diagnostics unavailable.',503);
        }
    }

    #[Route('/integration/saas/customer/organizations/{organizationId}/connector-drafts/{draftId}/diagnostics',methods:['GET'])]
    public function history(string $organizationId,string $draftId,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        $this->reader->requireOwned($organizationId,$user->issuer,$user->subject,$draftId);
        return new JsonResponse(['items'=>$this->attempts->history($organizationId,$user->issuer,$user->subject,$draftId)],200,self::HEADERS);
    }


    #[Route('/integration/saas/customer/organizations/{organizationId}/connector-drafts/{draftId}',methods:['PATCH','DELETE'])]
    public function lifecycle(string $organizationId,string $draftId,Request $request,#[CurrentUser] ?TokenUser $user): JsonResponse
    {
        $user=$this->identity($user);
        if (!$this->lifecycleEnabled) throw new NotFoundHttpException();
        if (!$this->configuration->ready()) return $this->error('Connector configuration unavailable.',503);
        try {
            $service=new TenantConnectorLifecycle($this->db,$this->entitlements,$this->configuration->vault(),$this->configuration->policy());
            if ($request->isMethod('DELETE')) {
                $service->remove($organizationId,$user->issuer,$user->subject,$draftId);
            } else {
                if ($request->getContentTypeFormat()!=='json'||strlen($request->getContent())>16384) return $this->error('Invalid modification.',400);
                $input=json_decode($request->getContent(),true,8,JSON_THROW_ON_ERROR);
                if (!is_array($input)) return $this->error('Invalid modification.',400);
                if (array_keys($input)===['name']&&is_string($input['name'])) {
                    $service->rename($organizationId,$user->issuer,$user->subject,$draftId,$input['name']);
                } elseif (array_keys($input)===['credentials']&&is_array($input['credentials'])) {
                    $service->rotate($organizationId,$user->issuer,$user->subject,$draftId,$input['credentials']);
                } else {
                    return $this->error('Invalid modification.',400);
                }
            }
            return new JsonResponse(['changed'=>true],200,self::HEADERS);
        } catch (AccessDeniedException) {
            return $this->error('Connector unavailable.',403);
        } catch (\JsonException|\InvalidArgumentException) {
            return $this->error('Invalid modification.',400);
        } catch (\DomainException) {
            return $this->error('Wait for the current diagnostic to finish.',409);
        } catch (\Throwable) {
            return $this->error('Connector modification unavailable.',503);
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
