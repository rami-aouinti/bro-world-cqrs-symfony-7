<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Application\WebhookSignature;
use PHPUnit\Framework\TestCase;
final class WebhookSignatureTest extends TestCase
{
    public function testSignatureAndReplayWindow():void
    {
        $t='1796500000';$body='{"event_id":"one","type":"catalog.changed"}';$secret='test';
        $sig='sha256='.hash_hmac('sha256',$t.'.'.$body,$secret);
        self::assertTrue(WebhookSignature::valid($secret,$t,$sig,$body,(int)$t));
        self::assertFalse(WebhookSignature::valid($secret,$t,$sig,$body.' ',(int)$t));
        self::assertFalse(WebhookSignature::valid($secret,$t,$sig,$body,(int)$t+301));
    }
}
