<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Marketing\Infrastructure\WorkflowRepository;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class WorkflowController{
 public function __construct(private WorkflowRepository $workflows,private \App\Marketing\Infrastructure\WorkflowExecution $execution){}
 #[Route('/marketing/admin/workflows',methods:['GET'])]
 public function list():JsonResponse{return new JsonResponse($this->workflows->list(),200,['Cache-Control'=>'no-store']);}
 #[Route('/marketing/admin/workflows/{id}/enabled',methods:['PUT'])]
 public function toggle(string $id,Request $r):JsonResponse{
  try{$d=$r->toArray();if(!is_bool($d['enabled']??null)||!is_int($d['version']??null))throw new \InvalidArgumentException('Invalid activation request');$this->execution->toggle($id,$d['version'],$d['enabled']);return $this->list();}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
  catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
 }
 #[Route('/marketing/admin/workflows/{id}/stats',methods:['GET'])]
 public function stats(string $id):JsonResponse{
  try{return new JsonResponse($this->execution->stats($id),200,['Cache-Control'=>'no-store']);}catch(\InvalidArgumentException){return new JsonResponse(['error'=>'Invalid workflow'],400);}
 }
 #[Route('/marketing/admin/workflows/{id}',methods:['PUT'])]
 public function save(string $id,Request $r):JsonResponse{
  try{return new JsonResponse($this->workflows->save($id,$r->toArray()),200,['Cache-Control'=>'no-store']);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
  catch(\DomainException){return new JsonResponse(['error'=>'Workflow version conflict'],409);}
 }

 #[Route('/marketing/admin/workflows/preview', methods: ['POST'])]
 public function preview(Request $request): JsonResponse
 {
    $headers = ['Cache-Control' => 'private, no-store'];
    if (strlen($request->getContent()) > 65536) {
        return new JsonResponse(['error' => 'Workflow graph too large'], 413, $headers);
    }

    try {
        $input = $request->toArray();
        if (!is_array($input['graph'] ?? null)) {
            throw new \InvalidArgumentException('Workflow graph required');
        }

        return new JsonResponse(
            \App\Marketing\Domain\JourneyPreview::inspect($input['graph']) + [
                'execution_enabled' => \App\Marketing\Infrastructure\WorkflowExecution::enabled()
                    && getenv('MARKETING_NEWSLETTER_DELIVERY_ENABLED') === '1',
            ],
            200,
            $headers
        );
    } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $error) {
        return new JsonResponse(['error' => $error->getMessage()], 400, $headers);
    }
 }
}
