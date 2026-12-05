<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\ScheduleStore;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class ScheduleController
{
    public function __construct(private ScheduleStore $schedules){}
    #[Route('/integration/admin/schedules',methods:['GET'])]
    public function list():JsonResponse{return new JsonResponse(['items'=>$this->schedules->list()],200,['Cache-Control'=>'no-store']);}
    #[Route('/integration/admin/connections/{id}/schedule',methods:['PUT'])]
    public function save(string $id,Request $request):JsonResponse
    {
        try{return new JsonResponse($this->schedules->save($id,$request->toArray()));}
        catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
    }
}
