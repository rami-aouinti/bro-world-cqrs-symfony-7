<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;

use App\Catalog\Application\Taxonomy\ManageTaxonomy;
use App\Catalog\Application\Variants\ManageVariants;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class ExternalEnrichmentController
{
    public function __construct(private Connection $db,private ManageTaxonomy $taxonomy,private ManageVariants $variants){}
    #[Route('/catalog/integrations/connections/{connection}/products/{externalId}/enrichment/{kind}',requirements:['kind'=>'categories|attributes'],methods:['POST'])]
    public function enrich(string $connection,string $externalId,string $kind,Request $request):JsonResponse
    {
        if(!Uuid::isValid($connection)||!preg_match('/^[a-f0-9]{32}$/D',$externalId))return new JsonResponse(['error'=>'Invalid external identity'],400);
        $id=$this->db->fetchOne('SELECT product_id FROM catalog_external_products WHERE connection_id=? AND external_id=?',[$connection,$externalId]);
        if(!$id)return new JsonResponse(['error'=>'Import product before enrichment'],409);
        if(!$this->db->fetchOne('SELECT id FROM catalog_products WHERE id=?',[$id]))return new JsonResponse(['error'=>'Product projection not ready'],409);
        try{
            $data=$request->toArray();
            if(($data['approved']??null)!==true||!is_array($data['values']??null))throw new \InvalidArgumentException('Explicit approval and values required');
            $result=$kind==='categories'?$this->taxonomy->addCategories($id,$data['values']):$this->variants->addExternalAttributes($id,$data['values']);
            return new JsonResponse(['product_id'=>$id,'kind'=>$kind,'result'=>$result],200,['Cache-Control'=>'no-store']);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
        catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
    }
}
