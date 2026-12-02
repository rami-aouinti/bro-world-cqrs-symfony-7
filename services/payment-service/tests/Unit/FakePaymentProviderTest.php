<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Commerce\PaymentRequest;
use App\Payment\Provider\FakePaymentProvider;
use PHPUnit\Framework\TestCase;
final class FakePaymentProviderTest extends TestCase
{
    private const ID='15eab25a-6178-434f-8c15-94bca7361bf3';
    public function testFakeDecisions():void
    {
        foreach(['approve'=>'authorized','decline'=>'declined'] as $choice=>$status){
            $r=PaymentRequest::fromArray(self::ID,['owner_hash'=>str_repeat('a',64),'cents'=>1000,'currency'=>'EUR','choice'=>$choice,'provider'=>'fake']);
            self::assertSame($status,(new FakePaymentProvider())->authorize($r));
        }
    }
    public function testExternalProviderCannotBeSimulated():void
    {
        $this->expectException(\InvalidArgumentException::class);
        PaymentRequest::fromArray(self::ID,['owner_hash'=>str_repeat('a',64),'cents'=>1000,'currency'=>'EUR','choice'=>'approve','provider'=>'stripe']);
    }
}
