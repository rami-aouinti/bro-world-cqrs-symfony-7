<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use App\Integration\Infrastructure\Security\CredentialVault;
final readonly class CatalogStaging
{
    public const PAGE_SIZE=25;
    public const MAX_PAGES=1000;
    public function __construct(private Connection $db,private CredentialVault $vault,private ConnectorProductReader $reader,private ProductMapper $mapper,private StagingStore $store,private MappingStore $mappings){}
    public function collect(array $job): array
    {
        $id=$job['connection_id'];
        $row=$this->db->fetchAssociative('SELECT connector,endpoint,credentials_ciphertext,enabled FROM integration_connections WHERE id=?',[$id]);
        if(!$row||!$row['credentials_ciphertext'])throw new \RuntimeException('Connection unavailable');
        $credentials=$this->vault->decrypt($row['credentials_ciphertext'],$id.'|'.$row['connector'].'|'.$row['endpoint']);
        $window=null;
        if($job['operation']==='products.delta'){
            if(!(bool)$row['enabled']||!$job['delta_from']||!$job['delta_until'])throw new \RuntimeException('Delta connection or window unavailable');
            $format=static fn(string $date)=>(new \DateTimeImmutable($date,new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.u\Z');
            $window=['from'=>$format($job['delta_from']),'until'=>$format($job['delta_until'])];
        }
        $rules=$this->mappings->version($id,(int)($job['mapping_version']??0));
        $checkpoint=$this->store->checkpoint($job['id']);
        if((bool)$checkpoint['completed'])return $this->store->summary($job['id']);
        for($page=(int)$checkpoint['next_page'];$page<=self::MAX_PAGES;$page++){
            $rows=$this->reader->products($row['connector'],$row['endpoint'],$credentials,$page,self::PAGE_SIZE,$window);
            $items=[];$invalid=0;
            foreach($rows as $product){
                try{if(!is_array($product))throw new \InvalidArgumentException('Invalid row');$items[]=MappingRules::apply($this->mapper->map($product),$rules);}
                catch(\InvalidArgumentException){$invalid++;}
            }
            $complete=count($rows)<self::PAGE_SIZE;
            $this->store->savePage($job,$page,$items,$invalid,$complete);
            if($complete)return $this->store->summary($job['id']);
        }
        throw new \RuntimeException('Staging page limit exceeded');
    }
}
