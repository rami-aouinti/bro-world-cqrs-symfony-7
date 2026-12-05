<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\ConnectionManager;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class CredentialController
{
    public function __construct(private ConnectionManager $manager){}
    #[Route('/integration/admin/connections/{id}/credentials',methods:['PUT'])]
    public function rotate(string $id,Request $request):JsonResponse
    {
        try{return new JsonResponse($this->manager->rotate($id,$request->toArray()),200,['Cache-Control'=>'no-store']);}
        catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>'Invalid credentials or connection'],400);}
        catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
        catch(\RuntimeException){return new JsonResponse(['error'=>'Credential validation failed'],502);}
    }
}
