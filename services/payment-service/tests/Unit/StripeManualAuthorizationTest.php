<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Payment\Provider\StripeSandbox;
use App\Payment\Application\SandboxCheckoutLab;
use App\Payment\Application\SandboxAttemptStore;
use PHPUnit\Framework\TestCase;
final class StripeManualAuthorizationTest extends TestCase
{
    private function intent():array {return ['livemode'=>false,'capture_method'=>'manual','amount'=>1000,'currency'=>'eur','metadata'=>['sandbox_binding'=>'binding'],'status'=>'requires_capture','amount_capturable'=>1000];}
    public function testAuthorizationIsNotCapture():void
    {
        StripeSandbox::assertManualIntent($this->intent(),'binding',1000,'EUR');
        self::assertSame('authorized',SandboxCheckoutLab::manualStatus('requires_capture'));
        self::assertTrue(SandboxAttemptStore::allows('authorized','succeeded'));
        self::assertTrue(SandboxAttemptStore::allows('authorized','cancelled'));
        self::assertFalse(SandboxAttemptStore::allows('authorized','pending'));
    }
    public function testRejectsLiveIntent():void
    {
        $this->expectException(\DomainException::class);
        StripeSandbox::assertManualIntent(array_replace($this->intent(),['livemode'=>true]),'binding',1000,'EUR');
    }
    public function testRejectsIncompleteCapture():void
    {
        $this->expectException(\DomainException::class);
        StripeSandbox::assertManualIntent(array_replace($this->intent(),['status'=>'succeeded','amount_received'=>999]),'binding',1000,'EUR');
    }
    public function testRejectsWrongOwnerBinding():void
    {
        $this->expectException(\DomainException::class);
        StripeSandbox::assertManualIntent($this->intent(),'other',1000,'EUR');
    }
}
