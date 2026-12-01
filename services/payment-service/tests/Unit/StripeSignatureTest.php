<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Payment\Provider\StripeSignature;
use PHPUnit\Framework\TestCase;
final class StripeSignatureTest extends TestCase
{
    public function testValidAndTamperedAndExpired():void
    {
        $body='{"id":"evt_123"}';$t=1700000000;$secret='whsec_test';
        $header='t='.$t.',v1='.hash_hmac('sha256',$t.'.'.$body,$secret);
        self::assertTrue(StripeSignature::valid($body,$header,$secret,$t));
        self::assertFalse(StripeSignature::valid($body.' ',$header,$secret,$t));
        self::assertFalse(StripeSignature::valid($body,$header,$secret,$t+301));
        self::assertFalse(StripeSignature::valid($body,$header,'wrong',$t));
        self::assertFalse(StripeSignature::valid($body,$header.',t='.$t,$secret,$t));
    }
}
