<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\ProductImportRequests;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class ImportController
{
    public function __construct(private ProductImportRequests $imports){}
    #[Route('/integration/admin/jobs/{id}/staged-products/{externalId}/import',methods:['POST'])]
    public function requestImport(string $id,string $externalId,Request $request): JsonResponse
    {
        try{return new JsonResponse($this->imports->request($id,$externalId,$request->toArray()),202);}
        catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
        catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
    }
}
