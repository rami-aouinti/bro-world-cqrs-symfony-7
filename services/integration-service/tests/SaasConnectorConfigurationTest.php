<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\SaasConnectorConfiguration;
use PHPUnit\Framework\TestCase;

final class SaasConnectorConfigurationTest extends TestCase
{
    public function testSeparateKeyAndApprovedHostsRequired(): void
    {
        $config=new SaasConnectorConfiguration(str_repeat('a',64),'example.com, shop.example.org',str_repeat('b',64));
        self::assertTrue($config->ready());
        self::assertSame('https://example.com',$config->policy()->normalize('https://example.com'));
        self::assertFalse($config->policy()->isSandbox('http://integration-sandbox-service:8080'));
    }

    public function testSharedKeyIsRejectedRegardlessOfHexCase(): void
    {
        self::assertFalse((new SaasConnectorConfiguration(str_repeat('A',64),'example.com',str_repeat('a',64)))->ready());
    }

    public function testMissingConfigurationFailsClosed(): void
    {
        self::assertFalse((new SaasConnectorConfiguration('','',str_repeat('b',64)))->ready());
        self::assertFalse((new SaasConnectorConfiguration(str_repeat('a',64),'127.0.0.1',str_repeat('b',64)))->ready());
        self::assertFalse((new SaasConnectorConfiguration(str_repeat('a',64),'example.com/',str_repeat('b',64)))->ready());
    }
}
