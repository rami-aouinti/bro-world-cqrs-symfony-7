<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\SnapshotComparison;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class SnapshotComparisonController
{
    public function __construct(private SnapshotComparison $comparison){}
    #[Route('/integration/admin/jobs/{id}/comparison',methods:['GET'])]
    public function compare(string $id,Request $request):JsonResponse
    {
        try{return new JsonResponse($this->comparison->compare($request->query->getString('baseline'),$id,$request->query->getInt('page',1)),200,['Cache-Control'=>'no-store']);}
        catch(\InvalidArgumentException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
    }
}
