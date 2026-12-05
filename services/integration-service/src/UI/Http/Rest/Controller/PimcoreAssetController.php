<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Infrastructure\Connector\PimcoreAssetReader;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class PimcoreAssetController
{
    public function __construct(private Connection $db,private PimcoreAssetReader $assets){}
    #[Route('/integration/admin/jobs/{job}/staged-products/{externalId}/pimcore-asset',methods:['POST'])]
    public function asset(string $job,string $externalId,Request $request):JsonResponse
    {
        if(!Uuid::isValid($job)||!preg_match('/^[a-f0-9]{32}$/D',$externalId))return new JsonResponse(['error'=>'Invalid identity'],400);
        try{
            $input=$request->toArray();$index=$input['index']??null;
            if(($input['approved']??null)!==true||!is_int($index)||$index<0||$index>=20)throw new \InvalidArgumentException('Explicit approval and image index required');
            $row=$this->db->fetchAssociative("SELECT c.endpoint,s.payload FROM integration_jobs j JOIN integration_connections c ON c.id=j.connection_id JOIN integration_checkpoints k ON k.job_id=j.id JOIN integration_staged_products s ON s.job_id=j.id WHERE j.id=? AND s.external_id=? AND c.connector='pimcore' AND c.enabled=1 AND j.status='succeeded' AND k.completed=1",[$job,$externalId]);
            if(!$row)return new JsonResponse(['error'=>'Completed Pimcore staging required'],409);
            $payload=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
            $images=$payload['pimcore_metadata']['images']??null;
            if(!is_array($images)||!array_is_list($images)||!is_string($images[$index]??null))throw new \InvalidArgumentException('Unknown staged image');
            return new JsonResponse($this->assets->read($row['endpoint'],$images[$index]),200,['Cache-Control'=>'no-store']);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
        catch(\RuntimeException){return new JsonResponse(['error'=>'Asset retrieval failed'],502);}
    }
}
