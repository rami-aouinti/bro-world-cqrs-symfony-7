<?php
declare(strict_types=1);
namespace App\Integration\Application;
use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};
use App\Integration\Infrastructure\Connector\ShopwareConnectionTester;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class ConnectionManager
{
    public function __construct(private Connection $db,private ConnectorRegistry $registry,private CredentialVault $vault,private EndpointPolicy $policy,private ShopwareConnectionTester $shopware,private ConnectorProductReader $reader) {}
    public function list(): array
    {
        return $this->db->fetchAllAssociative('SELECT id,connector,name,endpoint,enabled,created_at FROM integration_connections ORDER BY created_at DESC LIMIT 200');
    }
    public function create(array $data): array
    {
        $name = $data['name']??null; $type = $data['connector']??null; $endpoint = $data['endpoint']??null;
        $credentials = $data['credentials']??null;
        if (!is_string($name)||trim($name)===''||strlen($name)>160||!is_string($type)||!$this->registry->has($type)||!is_string($endpoint)||!is_array($credentials)) throw new \InvalidArgumentException('Invalid connection data');
        if (!in_array($type,['shopware','sylius','akeneo','pimcore','odoo','sap'],true)) throw new \InvalidArgumentException('Connector is not implemented yet');
        $keys=$type==='shopware'?['client_id','client_secret']:($type==='odoo'?['access_token','database']:($type==='pimcore'?['api_key','configuration']:['access_token']));
        foreach ($keys as $key) {
            if (!is_string($credentials[$key]??null)||$credentials[$key]===''||strlen($credentials[$key])>4096) throw new \InvalidArgumentException('Missing or invalid connector credentials');
        }
        if($type==='pimcore'){
            \App\Integration\Infrastructure\Connector\PimcoreProductReader::validateCredentials($credentials);
            if(isset($credentials['schema'])){
                if(!is_string($credentials['schema'])||strlen($credentials['schema'])>4096)throw new \InvalidArgumentException('Invalid Pimcore schema');
                \App\Integration\Infrastructure\Connector\PimcoreProductReader::schema($credentials);
                $keys[]='schema';
            }
        }
        if($type==='odoo'&&!preg_match('/^[A-Za-z0-9_.-]{1,128}$/D',$credentials['database']))throw new \InvalidArgumentException('Invalid database name');
        $id=Uuid::uuid4()->toString();
        $row=['id'=>$id,'connector'=>$type,'name'=>trim($name),'endpoint'=>$this->policy->normalize($endpoint),'enabled'=>0,'created_at'=>gmdate('Y-m-d H:i:s')];
        $this->db->insert('integration_connections',$row+['credentials_ciphertext'=>$this->vault->encrypt(array_intersect_key($credentials,array_flip($keys)),$id.'|'.$type.'|'.$row['endpoint'])]);
        return $row;
    }
    public function test(string $id): ?bool
    {
        $row=$this->db->fetchAssociative('SELECT * FROM integration_connections WHERE id = ?',[$id]);
        if (!$row) return null;
        if (!$row['credentials_ciphertext']) throw new \InvalidArgumentException('Connection is not configured');
        $credentials=$this->vault->decrypt($row['credentials_ciphertext'],$id.'|'.$row['connector'].'|'.$row['endpoint']);
        if($row['connector']==='shopware')return $this->shopware->test($row['endpoint'],$credentials);
        $this->reader->products($row['connector'],$row['endpoint'],$credentials,1,1);
        return true;
    }

    public function rotate(string $id,array $credentials):array
    {
        if(!Uuid::isValid($id))throw new \InvalidArgumentException('Invalid connection ID');
        $row=$this->db->fetchAssociative('SELECT connector,endpoint,credentials_ciphertext FROM integration_connections WHERE id=?',[$id]);
        if(!$row||!$row['credentials_ciphertext'])throw new \InvalidArgumentException('Connection unavailable');
        $type=$row['connector'];
        $keys=$type==='shopware'?['client_id','client_secret']:($type==='pimcore'?['api_key']:['access_token']);
        foreach($keys as $key){
            if(!is_string($credentials[$key]??null)||$credentials[$key]===''||strlen($credentials[$key])>4096)throw new \InvalidArgumentException('Invalid credentials');
        }
        $aad=$id.'|'.$type.'|'.$row['endpoint'];
        $next=array_intersect_key($credentials,array_flip($keys));
        if($type==='pimcore'){
            $old=$this->vault->decrypt($row['credentials_ciphertext'],$aad);
            $next['configuration']=$old['configuration'];
            if(isset($old['schema']))$next['schema']=$old['schema'];
        }
        if($type==='odoo'){
            $old=$this->vault->decrypt($row['credentials_ciphertext'],$aad);
            $next['database']=$old['database'];
        }
        if($type==='shopware'){
            if(!$this->shopware->test($row['endpoint'],$next))throw new \RuntimeException('Credential test failed');
        }else{$this->reader->products($type,$row['endpoint'],$next,1,1);}
        return $this->db->transactional(function()use($id,$row,$next,$aad):array{
            $current=$this->db->fetchAssociative('SELECT credentials_ciphertext FROM integration_connections WHERE id=? FOR UPDATE',[$id]);
            if(!$current||$current['credentials_ciphertext']!==$row['credentials_ciphertext'])throw new \DomainException('Credentials changed concurrently');
            if($this->db->fetchOne("SELECT id FROM integration_jobs WHERE connection_id=? AND status IN ('queued','running') LIMIT 1",[$id]))throw new \DomainException('Wait for active jobs before rotating credentials');
            $this->db->update('integration_connections',['credentials_ciphertext'=>$this->vault->encrypt($next,$aad)],['id'=>$id]);
            return ['id'=>$id,'rotated'=>true];
        });
    }
}
