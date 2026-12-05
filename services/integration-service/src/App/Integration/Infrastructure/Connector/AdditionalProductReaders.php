<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Connector;
final readonly class AdditionalProductReaders
{
    public function __construct(private ExternalJsonClient $http){}
    public static function externalId(string $type,string $id):string{return substr(hash('sha256',$type.':'.$id),0,32);}
    public function products(string $type,string $endpoint,array $credentials,int $page,int $limit):array
    {
        if($page<1||$limit<1||$limit>50)throw new \InvalidArgumentException('Invalid page');
        return match($type){
            'sylius'=>$this->sylius($endpoint,$credentials,$page,$limit),
            'akeneo'=>$this->akeneo($endpoint,$credentials,$page,$limit),
            'odoo'=>$this->odoo($endpoint,$credentials,$page,$limit),
            'sap'=>$this->sap($endpoint,$credentials,$page,$limit),
            default=>throw new \InvalidArgumentException('Unsupported reader')
        };
    }
    private function sylius(string $endpoint,array $credentials,int $page,int $limit):array
    {
        $response=$this->http->request($endpoint,'/api/v2/admin/products?'.http_build_query(['page'=>$page,'itemsPerPage'=>$limit,'order[code]'=>'asc']),null,$credentials['access_token']);
        $rows=$response['hydra:member']??$response['member']??null;
        if(!is_array($rows)||!array_is_list($rows)||count($rows)>$limit)throw new \RuntimeException('Invalid Sylius collection');
        return array_map(static function($r){
            if(!is_array($r)||!is_string($r['code']??null)||$r['code']==='')return [];
            $translation=$r['translations']['en_US']??$r['translations']['en_GB']??null;
            return ['id'=>self::externalId('sylius',$r['code']),'productNumber'=>$r['code'],'name'=>$translation['name']??$r['name']??null,'active'=>$r['enabled']??null,'updatedAt'=>$r['updatedAt']??null];
        },$rows);
    }
    private function akeneo(string $endpoint,array $credentials,int $page,int $limit):array
    {
        $response=$this->http->request($endpoint,'/api/rest/v1/products?'.http_build_query(['page'=>$page,'limit'=>$limit,'pagination_type'=>'page']),null,$credentials['access_token']);
        $rows=$response['_embedded']['items']??null;
        if(!is_array($rows)||!array_is_list($rows)||count($rows)>$limit)throw new \RuntimeException('Invalid Akeneo collection');
        return array_map(static function($r){
            if(!is_array($r)||!is_string($r['identifier']??null)||$r['identifier']==='')return [];
            $name=null;
            foreach(($r['values']['name']??[]) as $value){if(is_array($value)&&is_string($value['data']??null)&&in_array($value['locale']??null,[null,'en_US'],true)){$name=$value['data'];break;}}
            return ['id'=>self::externalId('akeneo',$r['identifier']),'productNumber'=>$r['identifier'],'name'=>$name,'active'=>$r['enabled']??null,'updatedAt'=>$r['updated']??null];
        },$rows);
    }

    private function odoo(string $endpoint,array $credentials,int $page,int $limit):array
    {
        $rows=$this->http->request($endpoint,'/json/2/product.product/search_read',['domain'=>[],'fields'=>['id','default_code','name','active','write_date'],'offset'=>($page-1)*$limit,'limit'=>$limit,'order'=>'id asc','context'=>['active_test'=>false]],$credentials['access_token'],$credentials['database']);
        if(!array_is_list($rows)||count($rows)>$limit)throw new \RuntimeException('Invalid Odoo collection');
        return array_map(static function($r){
            if(!is_array($r)||!is_int($r['id']??null)||$r['id']<=0)return [];
            return ['id'=>self::externalId('odoo',(string)$r['id']),'productNumber'=>$r['default_code']??null,'name'=>$r['name']??null,'active'=>$r['active']??null,'updatedAt'=>$r['write_date']??null];
        },$rows);
    }
    private function sap(string $endpoint,array $credentials,int $page,int $limit):array
    {
        $query=http_build_query(['$format'=>'json','$select'=>'Product','$orderby'=>'Product asc','$top'=>$limit,'$skip'=>($page-1)*$limit],'','&',PHP_QUERY_RFC3986);
        $response=$this->http->request($endpoint,'/sap/opu/odata/sap/API_PRODUCT_SRV/A_Product?'.$query,null,$credentials['access_token']);
        $rows=$response['d']['results']??null;
        if(!is_array($rows)||!array_is_list($rows)||count($rows)>$limit||isset($response['d']['__next']))throw new \RuntimeException('Unsupported SAP collection or server-driven pagination');
        return array_map(static function($r){
            if(!is_array($r)||!is_string($r['Product']??null)||$r['Product']==='')return [];
            return ['id'=>self::externalId('sap',$r['Product']),'productNumber'=>$r['Product'],'name'=>null];
        },$rows);
    }
}
