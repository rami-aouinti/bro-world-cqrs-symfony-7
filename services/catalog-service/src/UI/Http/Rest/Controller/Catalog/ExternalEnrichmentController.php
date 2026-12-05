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
    public function __construct(private Connection $db,private ManageTaxonomy $taxonomy,private ManageVariants $variants,private \App\Catalog\Application\Media\ManageMedia $media){}
    #[Route('/catalog/integrations/connections/{connection}/products/{externalId}/enrichment/{kind}',requirements:['kind'=>'categories|attributes|images|variants'],methods:['POST'])]
    public function enrich(string $connection,string $externalId,string $kind,Request $request):JsonResponse
    {
        if(!Uuid::isValid($connection)||!preg_match('/^[a-f0-9]{32}$/D',$externalId))return new JsonResponse(['error'=>'Invalid external identity'],400);
        $id=$this->db->fetchOne('SELECT product_id FROM catalog_external_products WHERE connection_id=? AND external_id=?',[$connection,$externalId]);
        if(!$id)return new JsonResponse(['error'=>'Import product before enrichment'],409);
        if(!$this->db->fetchOne('SELECT id FROM catalog_products WHERE id=?',[$id]))return new JsonResponse(['error'=>'Product projection not ready'],409);
        try{
            $data=$request->toArray();
            if(($data['approved']??null)!==true||!is_array($data['values']??null))throw new \InvalidArgumentException('Explicit approval and values required');
            $result=match($kind){
                'categories'=>$this->taxonomy->addCategories($id,$data['values']),
                'attributes'=>$this->variants->addExternalAttributes($id,$data['values']),
                'images'=>$this->image($id,$data['values']),
                'variants'=>$this->variant($id,$data['values']),
            };
            return new JsonResponse(['product_id'=>$id,'kind'=>$kind,'result'=>$result],200,['Cache-Control'=>'no-store']);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
        catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
    }
    private function image(string $id,array $values):array
    {
        $encoded=$values['data']??null;
        if(!is_string($encoded)||strlen($encoded)>1000000||($bytes=base64_decode($encoded,true))===false)throw new \InvalidArgumentException('Invalid image');
        $source=Uuid::uuid5(Uuid::NAMESPACE_URL,'pimcore-image:'.hash('sha256',$bytes))->toString();
        return $this->media->upload($id,['data'=>$encoded,'source_media_id'=>$source,'position'=>$values['position']??0,'alt_text'=>$values['alt_text']??'']);
    }
    private function variant(string $id,array $values):array
    {
        if(!is_array($values['attributes']??null)||!array_is_list($values['attributes'])||count($values['attributes'])>20)throw new \InvalidArgumentException('Expected variant attributes');
        $options=[];
        foreach($values['attributes'] as $value){
            if(!is_string($value)||!str_contains($value,'='))throw new \InvalidArgumentException('Expected code=label');
            [$code,$label]=explode('=',$value,2);
            $matches=$this->db->fetchFirstColumn('SELECT o.id FROM catalog_attribute_options o JOIN catalog_attributes a ON a.id=o.attribute_id WHERE a.code=? AND o.label=?',[$code,$label]);
            if(count($matches)!==1)throw new \InvalidArgumentException('Unknown or ambiguous option');
            $options[]=$matches[0];
        }
        return $this->variants->create($id,['option_ids'=>$options,'sku'=>$values['sku']??null,'name'=>$values['name']??null,'description'=>$values['description']??null,'cents'=>$values['cents']??null]);
    }
}
