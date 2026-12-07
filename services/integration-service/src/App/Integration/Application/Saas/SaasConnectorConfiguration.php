<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};

final readonly class SaasConnectorConfiguration
{
    public function __construct(#[\SensitiveParameter] private string $key,private string $hosts,#[\SensitiveParameter] private string $platformKey) {}

    public function ready(): bool
    {
        if (!preg_match('/^[a-fA-F0-9]{64}$/D',$this->key)||!preg_match('/^[a-fA-F0-9]{64}$/D',$this->platformKey)||hash_equals(strtolower($this->platformKey),strtolower($this->key))) {
            return false;
        }
        if (trim($this->hosts)==='') {
            return false;
        }
        $policy=new EndpointPolicy($this->hosts);
        foreach (explode(',',$this->hosts) as $host) {
            $host=strtolower(trim($host));
            try {
                if ($policy->normalize('https://'.$host)!=='https://'.$host) return false;
            } catch (\InvalidArgumentException) {
                return false;
            }
        }
        return true;
    }

    public function vault(): CredentialVault
    {
        if (!$this->ready()) throw new \RuntimeException('Connector configuration unavailable.');
        return new CredentialVault($this->key);
    }

    public function policy(): EndpointPolicy
    {
        if (!$this->ready()) throw new \RuntimeException('Connector configuration unavailable.');
        return new EndpointPolicy($this->hosts);
    }

    public function __debugInfo(): array { return ['configuration'=>'[redacted]']; }
}
