<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Connector;

final readonly class PimcoreProductReader
{
    public function __construct(private ExternalJsonClient $http) {}

    public static function validateCredentials(array $credentials): void
    {
        if (!is_string($credentials['configuration'] ?? null) || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $credentials['configuration'])
            || !is_string($credentials['api_key'] ?? null) || !preg_match('/^[!-~]{1,512}$/D', $credentials['api_key'])) {
            throw new \InvalidArgumentException('Invalid Pimcore Datahub credentials');
        }
    }

    public static function schema(array $credentials): array
    {
        $raw=$credentials['schema']??'';
        $schema=$raw===''?[]:json_decode($raw,true);
        if(!is_array($schema)||array_is_list($schema)&&$schema!==[])throw new \InvalidArgumentException('Invalid Pimcore schema');
        $defaults=['listing'=>'getProductListing','sku'=>'sku','name'=>'name'];
        $allowed=[...array_keys($defaults),'stock','active','updatedAt','description','categories','images','attributes','variants','priceCents','currency','parentId'];
        foreach($schema as $key=>$value){
            if(!in_array($key,$allowed,true)||!is_string($value)||!preg_match('/^[A-Za-z][A-Za-z0-9_]{0,127}$/D',$value))throw new \InvalidArgumentException('Invalid Pimcore schema field');
        }
        return $schema+$defaults;
    }

    public static function query(array $credentials,int $page,int $limit,?array $window=null): string
    {
        $schema=self::schema($credentials);
        $fields=['id'];
        foreach($schema as $alias=>$field){
            if($alias==='listing')continue;
            $fields[]=$alias.': '.$field;
        }
        $filter='';
        if($window!==null){
            $from=new \DateTimeImmutable($window['from']);
            $until=new \DateTimeImmutable($window['until']);
            if($from >= $until)throw new \InvalidArgumentException('Invalid delta window');
            $json=json_encode(['modificationDate'=>['$gte'=>$from->getTimestamp(),'$lt'=>$until->getTimestamp()]],JSON_THROW_ON_ERROR);
            $filter=', filter: '.json_encode($json,JSON_THROW_ON_ERROR);
        }
        return '{ '.$schema['listing'].'(first: '.$limit.', after: '.(($page-1)*$limit).', sortBy: "id", sortOrder: "ASC"'.$filter.') { edges { node { '.implode(' ',$fields).' } } } }';
    }

    public function products(string $endpoint, array $credentials, int $page, int $limit,?array $window=null): array
    {
        self::validateCredentials($credentials);
        if ($page < 1 || $page > 1000 || $limit < 1 || $limit > 50) {
            throw new \InvalidArgumentException('Invalid page');
        }
        $path = '/pimcore-graphql-webservices/'.$credentials['configuration'].'?apikey='.rawurlencode($credentials['api_key']);
        $query = self::query($credentials,$page,$limit,$window);
        return self::normalize($this->http->request($endpoint, $path, ['query'=>$query]), $limit,self::schema($credentials)['listing']);
    }

    public static function normalize(array $response, int $limit,string $listing='getProductListing'): array
    {
        if (!empty($response['errors'])) throw new \RuntimeException('Pimcore GraphQL query failed');
        $rows = $response['data'][$listing]['edges'] ?? null;
        if (!is_array($rows) || !array_is_list($rows) || count($rows)>$limit) throw new \RuntimeException('Invalid Pimcore collection');
        return array_map(static function (mixed $edge): array {
            $node = is_array($edge) ? ($edge['node'] ?? null) : null;
            if (!is_array($node)) return [];
            $id = $node['id'] ?? null;
            if ((!is_int($id) && !is_string($id)) || !preg_match('/^[1-9][0-9]*$/D', (string)$id)) return [];
            return ['id'=>AdditionalProductReaders::externalId('pimcore',(string)$id), 'productNumber'=>$node['sku']??null, 'name'=>$node['name']??null,'stock'=>$node['stock']??null,'active'=>$node['active']??null,'updatedAt'=>$node['updatedAt']??null,'external_price'=>['cents'=>$node['priceCents']??null,'currency'=>$node['currency']??null],'pimcore_metadata'=>array_intersect_key($node,array_flip(['description','categories','images','attributes','variants','parentId']))];
        }, $rows);
    }
}
