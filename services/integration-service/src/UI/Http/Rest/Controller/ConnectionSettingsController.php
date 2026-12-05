<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use App\Integration\Application\ConnectionManager;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class ConnectionSettingsController
{
    public function __construct(private Connection $db,private ConnectionManager $manager){}
    #[Route('/integration/admin/connections/{id}/settings',methods:['PATCH'])]
    public function update(string $id,Request $request):JsonResponse
    {
        try{
            $data=$request->toArray();
            if(!Uuid::isValid($id)||!is_string($data['name']??null)||trim($data['name'])===''||strlen($data['name'])>160||!is_bool($data['enabled']??null))throw new \InvalidArgumentException('Valid name and enabled flag required');
            if(!$this->db->fetchOne('SELECT id FROM integration_connections WHERE id=?',[$id]))return new JsonResponse(['error'=>'Not found'],404);
            if($data['enabled']&&$this->manager->test($id)!==true)return new JsonResponse(['error'=>'Connection test failed'],409);
            $this->db->update('integration_connections',['name'=>trim($data['name']),'enabled'=>(int)$data['enabled']],['id'=>$id]);
            return new JsonResponse(['id'=>$id,'name'=>trim($data['name']),'enabled'=>$data['enabled']]);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
        catch(\RuntimeException){return new JsonResponse(['error'=>'Connection unavailable'],503);}
    }
}
