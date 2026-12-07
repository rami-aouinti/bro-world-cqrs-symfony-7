<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\StripeTestWebhookVerifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SaasStripeTestWebhookVerifierTest extends TestCase
{
    private const SECRET = 'whsec_test_example';
    private const NOW = 1796600000;

    private static function body(bool $live = false): string
    {
        return json_encode(['id'=>'evt_example','object'=>'event','type'=>'invoice.paid','livemode'=>$live,'data'=>['object'=>['id'=>'in_example']]], JSON_THROW_ON_ERROR);
    }

    private static function header(string $body, int $timestamp): string
    {
        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, self::SECRET);
    }

    public function testValidSignatureWithMultipleCandidates(): void
    {
        $body = self::body();
        $header = self::header($body, self::NOW).',v1='.str_repeat('0',64);
        $event = (new StripeTestWebhookVerifier(self::SECRET))->verify($body, $header, new \DateTimeImmutable('@'.self::NOW));
        self::assertSame('evt_example', $event['id']);
    }

    public static function invalidRequests(): iterable
    {
        $body = self::body();
        yield 'tampered body' => [$body.' ', self::header($body,self::NOW)];
        yield 'old signature' => [$body,self::header($body,self::NOW-301)];
        yield 'future signature' => [$body,self::header($body,self::NOW+301)];
        yield 'live mode' => [self::body(true),self::header(self::body(true),self::NOW)];
        yield 'duplicate timestamp' => [$body,self::header($body,self::NOW).',t='.self::NOW];
        yield 'missing signature' => [$body,'t='.self::NOW];
        yield 'wrong signature' => [$body,'t='.self::NOW.',v1='.str_repeat('0',64)];
    }

    #[DataProvider('invalidRequests')]
    public function testRejectsInvalidRequest(string $body, string $header): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new StripeTestWebhookVerifier(self::SECRET))->verify($body,$header,new \DateTimeImmutable('@'.self::NOW));
    }
}
