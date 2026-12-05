<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};
use PHPUnit\Framework\TestCase;
final class ConnectorSecurityTest extends TestCase
{
    public function testVaultRoundTrip(): void
    {
        $vault=new CredentialVault(str_repeat('ab',32));
        $value=['client_secret'=>'example'];
        $cipher=$vault->encrypt($value,'connection-1');
        self::assertNotSame($cipher,$vault->encrypt($value,'connection-1'));
        self::assertSame($value,$vault->decrypt($cipher,'connection-1'));
        $this->expectException(\RuntimeException::class);
        $vault->decrypt($cipher,'connection-2');
    }
    public function testAllowedOrigin(): void
    {
        $policy=new EndpointPolicy('shop.example.com');
        self::assertSame('https://shop.example.com',$policy->normalize('https://shop.example.com/'));
        $this->expectException(\InvalidArgumentException::class);
        $policy->normalize('http://127.0.0.1');
    }
    public function testUnlistedOrigin(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new EndpointPolicy('shop.example.com'))->normalize('https://other.example.com');
    }
}
