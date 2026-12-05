<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Infrastructure\Security\EndpointPolicy;
use PHPUnit\Framework\TestCase;
final class SandboxEndpointPolicyTest extends TestCase
{
 public function testExplicitOptIn():void{$p=new EndpointPolicy('',str_repeat('a',64));self::assertSame(EndpointPolicy::SANDBOX,$p->normalize(EndpointPolicy::SANDBOX));}
 public function testDisabledByDefault():void{$this->expectException(\InvalidArgumentException::class);(new EndpointPolicy(''))->normalize(EndpointPolicy::SANDBOX);}
 public function testOtherPrivateOriginRejected():void{$this->expectException(\InvalidArgumentException::class);(new EndpointPolicy('',str_repeat('a',64)))->normalize('http://mysql-integration:8080');}
}
