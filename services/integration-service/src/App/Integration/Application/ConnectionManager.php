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
        if (!in_array($type,['shopware','sylius','akeneo'],true)) throw new \InvalidArgumentException('Connector is not implemented yet');
        $keys=$type==='shopware'?['client_id','client_secret']:['access_token'];
        foreach ($keys as $key) {
            if (!is_string($credentials[$key]??null)||$credentials[$key]===''||strlen($credentials[$key])>4096) throw new \InvalidArgumentException('Missing or invalid connector credentials');
        }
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
}
