<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\ConnectionManager;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;

final readonly class ConnectionController
{
    public function __construct(private ConnectionManager $manager) {}
    #[Route('/integration/admin/connections',methods:['GET'])]
    public function list(): JsonResponse { return $this->response(['items'=>$this->manager->list()]); }
    #[Route('/integration/admin/connections',methods:['POST'])]
    public function create(Request $request): JsonResponse
    {
        try { return $this->response($this->manager->create($request->toArray()),201); }
        catch (\InvalidArgumentException | \Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->response(['error'=>$e->getMessage()],400); }
        catch (\RuntimeException $e) { return $this->response(['error'=>'Connection configuration failed'],503); }
    }
    #[Route('/integration/admin/connections/{id}/test',methods:['POST'])]
    public function test(string $id): JsonResponse
    {
        try {
            $result=$this->manager->test($id);
            return $result===null?$this->response(['error'=>'Not found'],404):$this->response(['connected'=>$result],$result?200:502);
        } catch (\InvalidArgumentException | \RuntimeException $e) { return $this->response(['connected'=>false,'error'=>'Connection test failed'],502); }
    }
    private function response(array $data,int $status=200): JsonResponse { return new JsonResponse($data,$status,['Cache-Control'=>'no-store']); }
}
