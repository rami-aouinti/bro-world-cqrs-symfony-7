<?php
declare(strict_types=1);
namespace App\Integration\Application;
use App\Integration\Infrastructure\Connector\{ShopwareProductReader,AdditionalProductReaders,PimcoreProductReader};
final readonly class ConnectorProductReader
{
    public function __construct(private ShopwareProductReader $shopware,private AdditionalProductReaders $additional,private PimcoreProductReader $pimcore){}
    public function products(string $type,string $endpoint,array $credentials,int $page,int $limit,?array $window=null):array
    {
        if($type==='shopware')return $this->shopware->products($endpoint,$credentials,$page,$limit,$window);
        if($type==='pimcore')return $this->pimcore->products($endpoint,$credentials,$page,$limit,$window);
        if($window!==null)throw new \InvalidArgumentException('Delta not supported for connector');
        return $this->additional->products($type,$endpoint,$credentials,$page,$limit);
    }
}
