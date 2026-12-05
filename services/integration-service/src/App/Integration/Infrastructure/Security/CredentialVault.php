<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Security;

final readonly class CredentialVault
{
    public function __construct(private string $keyHex) {}
    private function key(): string
    {
        if (!preg_match('/^[a-fA-F0-9]{64}$/D', $this->keyHex)) {
            throw new \RuntimeException('Integration encryption key not configured');
        }
        return hex2bin($this->keyHex);
    }
    public function encrypt(array $credentials, string $context): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt(json_encode($credentials, JSON_THROW_ON_ERROR), 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag, $context, 16);
        if ($cipher === false) throw new \RuntimeException('Credential encryption failed');
        return 'v1:'.base64_encode($iv.$tag.$cipher);
    }
    public function decrypt(string $payload, string $context): array
    {
        $raw = str_starts_with($payload,'v1:') ? base64_decode(substr($payload,3),true) : false;
        if ($raw === false || strlen($raw)<29) throw new \RuntimeException('Invalid encrypted credentials');
        $plain = openssl_decrypt(substr($raw,28),'aes-256-gcm',$this->key(),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16),$context);
        if ($plain === false) throw new \RuntimeException('Credential authentication failed');
        return json_decode($plain,true,512,JSON_THROW_ON_ERROR);
    }
}
