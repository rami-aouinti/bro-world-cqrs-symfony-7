<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{Plan, StripeCheckoutParameters, StripeSandboxConfig};
use PHPUnit\Framework\TestCase;

final class SaasStripeCheckoutParametersTest extends TestCase
{
    private const PRICES = ['starter'=>'price_starter', 'professional'=>'price_pro', 'enterprise'=>'price_enterprise'];

    public function testServerConfiguredPriceAndRedirects(): void
    {
        $config = new StripeSandboxConfig('sk_test_example', self::PRICES, 'https://connect.example.test');
        $builder = new StripeCheckoutParameters($config);
        $org = 'f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
        $data = $builder->build($org, Plan::Professional, 'cus_example');
        self::assertSame('subscription', $data['mode']);
        self::assertSame([['price'=>'price_pro', 'quantity'=>1]], $data['line_items']);
        self::assertSame($org, $data['subscription_data']['metadata']['organization_id']);
        self::assertSame('https://connect.example.test/billing/success?session_id={CHECKOUT_SESSION_ID}', $data['success_url']);
        self::assertSame(['customer'=>'cus_example','return_url'=>'https://connect.example.test/billing'], $builder->portal('cus_example'));
    }

    public function testLiveKeyIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new StripeSandboxConfig('sk_live_example', self::PRICES, 'https://connect.example.test');
    }

    public function testDuplicatePricesAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new StripeSandboxConfig('sk_test_example', array_fill_keys(array_keys(self::PRICES), 'price_same'), 'https://connect.example.test');
    }

    public function testNonHttpsRedirectIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new StripeSandboxConfig('sk_test_example', self::PRICES, 'http://connect.example.test');
    }
}
