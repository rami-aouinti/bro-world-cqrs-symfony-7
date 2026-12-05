<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use App\Integration\Infrastructure\Security\CredentialVault;
use App\Integration\Infrastructure\Connector\ShopwareProductReader;
final readonly class CatalogStaging
{
    public const PAGE_SIZE=25;
    public const MAX_PAGES=1000;
    public function __construct(private Connection $db,private CredentialVault $vault,private ShopwareProductReader $reader,private ProductMapper $mapper,private StagingStore $store){}
    public function collect(array $job): array
    {
        $id=$job['connection_id'];
        $row=$this->db->fetchAssociative('SELECT connector,endpoint,credentials_ciphertext FROM integration_connections WHERE id=?',[$id]);
        if(!$row||$row['connector']!=='shopware'||!$row['credentials_ciphertext'])throw new \RuntimeException('Connection unavailable');
        $credentials=$this->vault->decrypt($row['credentials_ciphertext'],$id.'|'.$row['connector'].'|'.$row['endpoint']);
        $checkpoint=$this->store->checkpoint($job['id']);
        if((bool)$checkpoint['completed'])return $this->store->summary($job['id']);
        for($page=(int)$checkpoint['next_page'];$page<=self::MAX_PAGES;$page++){
            $rows=$this->reader->products($row['endpoint'],$credentials,$page,self::PAGE_SIZE);
            $items=[];$invalid=0;
            foreach($rows as $product){
                try{if(!is_array($product))throw new \InvalidArgumentException('Invalid row');$items[]=$this->mapper->map($product);}
                catch(\InvalidArgumentException){$invalid++;}
            }
            $complete=count($rows)<self::PAGE_SIZE;
            $this->store->savePage($job,$page,$items,$invalid,$complete);
            if($complete)return $this->store->summary($job['id']);
        }
        throw new \RuntimeException('Staging page limit exceeded');
    }
}
