<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\StripePortalPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SaasStripePortalPolicyTest extends TestCase
{
    private function fixture(): array
    {
        return ['object'=>'billing_portal.session','livemode'=>false,'customer'=>'cus_example','url'=>'https://billing.stripe.com/p/session/example'];
    }

    public function testValidSandboxPortal(): void
    {
        self::assertSame($this->fixture()['url'], StripePortalPolicy::validatedUrl($this->fixture(), 'cus_example'));
    }

    public static function invalidResponses(): iterable
    {
        yield 'live mode' => ['livemode',true];
        yield 'wrong customer' => ['customer','cus_other'];
        yield 'wrong object' => ['object','checkout.session'];
        yield 'insecure URL' => ['url','http://billing.stripe.com/p/session/example'];
        yield 'lookalike host' => ['url','https://billing.stripe.com.example.test/p/session/example'];
        yield 'user info' => ['url','https://user@billing.stripe.com/p/session/example'];
        yield 'custom port' => ['url','https://billing.stripe.com:8443/p/session/example'];
    }

    #[DataProvider('invalidResponses')]
    public function testInvalidPortalIsRejected(string $field, mixed $value): void
    {
        $this->expectException(\DomainException::class);
        StripePortalPolicy::validatedUrl(array_replace($this->fixture(),[$field=>$value]), 'cus_example');
    }
}
