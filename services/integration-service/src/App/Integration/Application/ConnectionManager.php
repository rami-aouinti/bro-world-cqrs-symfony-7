<?php
declare(strict_types=1);
namespace App\Integration\Application;
use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};
use App\Integration\Infrastructure\Connector\ShopwareConnectionTester;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class ConnectionManager
{
    public function __construct(private Connection $db,private ConnectorRegistry $registry,private CredentialVault $vault,private EndpointPolicy $policy,private ShopwareConnectionTester $shopware) {}
    public function list(): array
    {
        return $this->db->fetchAllAssociative('SELECT id,connector,name,endpoint,enabled,created_at FROM integration_connections ORDER BY created_at DESC LIMIT 200');
    }
    public function create(array $data): array
    {
        $name = $data['name']??null; $type = $data['connector']??null; $endpoint = $data['endpoint']??null;
        $credentials = $data['credentials']??null;
        if (!is_string($name)||trim($name)===''||strlen($name)>160||!is_string($type)||!$this->registry->has($type)||!is_string($endpoint)||!is_array($credentials)) throw new \InvalidArgumentException('Invalid connection data');
        if ($type!=='shopware') throw new \InvalidArgumentException('Connector is not implemented yet');
        foreach (['client_id','client_secret'] as $key) {
            if (!is_string($credentials[$key]??null)||$credentials[$key]===''||strlen($credentials[$key])>4096) throw new \InvalidArgumentException('Missing or invalid Shopware credentials');
        }
        $id=Uuid::uuid4()->toString();
        $row=['id'=>$id,'connector'=>$type,'name'=>trim($name),'endpoint'=>$this->policy->normalize($endpoint),'enabled'=>0,'created_at'=>gmdate('Y-m-d H:i:s')];
        $this->db->insert('integration_connections',$row+['credentials_ciphertext'=>$this->vault->encrypt(['client_id'=>$credentials['client_id'],'client_secret'=>$credentials['client_secret']],$id.'|'.$type.'|'.$row['endpoint'])]);
        return $row;
    }
    public function test(string $id): ?bool
    {
        $row=$this->db->fetchAssociative('SELECT * FROM integration_connections WHERE id = ?',[$id]);
        if (!$row) return null;
        if ($row['connector']!==$this->shopware->type() || !$row['credentials_ciphertext']) throw new \InvalidArgumentException('Connection is not configured');
        return $this->shopware->test($row['endpoint'],$this->vault->decrypt($row['credentials_ciphertext'],$id.'|'.$row['connector'].'|'.$row['endpoint']));
    }
}
