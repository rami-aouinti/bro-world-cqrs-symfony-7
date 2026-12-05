<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use App\Integration\Infrastructure\Security\CredentialVault;
use App\Integration\Infrastructure\Connector\ShopwareProductReader;
final readonly class CatalogPreview
{
    public function __construct(private Connection $db,private CredentialVault $vault,private ShopwareProductReader $reader,private ProductMapper $mapper) {}
    public function collect(string $id): array
    {
        $row=$this->db->fetchAssociative('SELECT connector,endpoint,credentials_ciphertext FROM integration_connections WHERE id=?',[$id]);
        if(!$row||$row['connector']!=='shopware'||!$row['credentials_ciphertext']) throw new \RuntimeException('Connection unavailable');
        $credentials=$this->vault->decrypt($row['credentials_ciphertext'],$id.'|'.$row['connector'].'|'.$row['endpoint']);
        $items=[];$invalid=0;$pages=0;$truncated=false;
        for($page=1;$page<=4;$page++){
            $rows=$this->reader->products($row['endpoint'],$credentials,$page,25);$pages++;
            foreach($rows as $product){
                try {if(!is_array($product))throw new \InvalidArgumentException('Invalid row');$mapped=$this->mapper->map($product);$items[$mapped['external_id']]=$mapped;}
                catch(\InvalidArgumentException){$invalid++;}
            }
            if(count($rows)<25)break;
            if($page===4)$truncated=true;
        }
        return ['mode'=>'dry_run','pages'=>$pages,'valid'=>count($items),'invalid'=>$invalid,'possibly_truncated'=>$truncated,'items'=>array_values($items)];
    }
}
