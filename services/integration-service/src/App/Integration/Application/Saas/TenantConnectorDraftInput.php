<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use App\Integration\Infrastructure\Security\EndpointPolicy;

final readonly class TenantConnectorDraftInput
{
    private function __construct(public string $connector,public string $name,public string $endpoint,#[\SensitiveParameter] private array $credentials) {}

    public static function fromArray(#[\SensitiveParameter] array $input,EndpointPolicy $policy): self
    {
        $keys=['connector','name','endpoint','credentials'];
        if (array_diff(array_keys($input),$keys)||array_diff($keys,array_keys($input))) {
            throw new \InvalidArgumentException('Invalid connector configuration.');
        }
        $connector=$input['connector'];
        $name=$input['name'];
        $endpoint=$input['endpoint'];
        $credentials=$input['credentials'];
        // Initial pilot deliberately supports only Shopware. Other adapters
        // require dedicated credential and transport policy reviews.
        if ($connector!=='shopware'||!is_string($name)||trim($name)===''||strlen(trim($name))>160||!is_string($endpoint)||strlen($endpoint)>253||!is_array($credentials)) {
            throw new \InvalidArgumentException('Invalid connector configuration.');
        }
        if (count($credentials)!==2||!isset($credentials['client_id'],$credentials['client_secret'])) {
            throw new \InvalidArgumentException('Invalid connector credentials.');
        }
        foreach ($credentials as $value) {
            if (!is_string($value)||trim($value)===''||strlen($value)>4096) {
                throw new \InvalidArgumentException('Invalid connector credentials.');
            }
        }
        $normalized=$policy->normalize($endpoint);
        if (!str_starts_with($normalized,'https://')||$policy->isSandbox($normalized)) {
            throw new \InvalidArgumentException('Customer endpoints must use an approved HTTPS origin.');
        }
        return new self($connector,trim($name),$normalized,$credentials);
    }

    public function encryptedCredentials(\App\Integration\Infrastructure\Security\CredentialVault $vault,string $org,string $id): string
    {
        return $vault->encrypt($this->credentials,self::context($org,$id,$this->connector,$this->endpoint));
    }

    public static function context(string $org,string $id,string $connector,string $endpoint): string
    {
        return 'saas-draft-v1|'.$org.'|'.$id.'|'.$connector.'|'.$endpoint;
    }

    public function __debugInfo(): array
    {
        return ['connector'=>$this->connector,'name'=>'[redacted]','endpoint'=>'[redacted]','credentials'=>'[redacted]'];
    }
}
