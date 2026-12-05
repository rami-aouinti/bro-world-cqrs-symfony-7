<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\JobStore;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class JobController
{
    public function __construct(private JobStore $jobs) {}
    #[Route('/integration/admin/jobs',methods:['GET'])]
    public function list(): JsonResponse { return $this->response(['items'=>$this->jobs->list()]); }
    #[Route('/integration/admin/jobs/{id}',methods:['GET'])]
    public function get(string $id): JsonResponse { $job=$this->jobs->get($id); return $this->response($job??['error'=>'Not found'],$job?200:404); }
    #[Route('/integration/admin/jobs',methods:['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $data=$request->toArray();
            if (!is_string($data['connection_id']??null)||!is_string($data['operation']??null)) throw new \InvalidArgumentException('Connection and operation required');
            return $this->response($this->jobs->enqueue($data['connection_id'],$data['operation'],$request->headers->get('Idempotency-Key','')),202);
        } catch (\InvalidArgumentException | \Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->response(['error'=>$e->getMessage()],400); }
        catch (\DomainException $e) { return $this->response(['error'=>$e->getMessage()],409); }
    }
    #[Route('/integration/admin/jobs/{id}/replay',methods:['POST'])]
    public function replay(string $id): JsonResponse { return $this->jobs->replay($id)?$this->response($this->jobs->get($id),202):$this->response(['error'=>'Only failed jobs can be replayed'],409); }
    private function response(array $data,int $status=200): JsonResponse { return new JsonResponse($data,$status,['Cache-Control'=>'no-store']); }
}
