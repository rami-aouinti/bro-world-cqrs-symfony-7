<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{StripeCheckoutCompletionPolicy, StripeReconciliationTarget};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SaasStripeCheckoutCompletionPolicyTest extends TestCase
{
    private const ORG = 'f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';

    private function attempt(): array
    {
        return ['organization_id'=>self::ORG,'customer_id'=>'cus_example','session_id'=>'cs_test_example'];
    }

    private function session(): array
    {
        return ['object'=>'checkout.session','id'=>'cs_test_example','livemode'=>false,'customer'=>'cus_example','subscription'=>'sub_example','client_reference_id'=>self::ORG,'mode'=>'subscription','status'=>'complete'];
    }

    private function target(): StripeReconciliationTarget
    {
        $target = StripeReconciliationTarget::fromVerifiedEvent(['type'=>'checkout.session.completed','data'=>['object'=>['subscription'=>'sub_example','customer'=>'cus_example']]]);
        self::assertNotNull($target);
        return $target;
    }

    public function testMatchingCompletion(): void
    {
        StripeCheckoutCompletionPolicy::assertMatches($this->session(),$this->attempt(),$this->target(),'cs_test_example');
        $this->addToAssertionCount(1);
    }

    public static function mismatches(): iterable
    {
        yield 'live mode' => ['livemode',true];
        yield 'wrong customer' => ['customer','cus_other'];
        yield 'wrong subscription' => ['subscription','sub_other'];
        yield 'wrong tenant' => ['client_reference_id','other'];
        yield 'open checkout' => ['status','open'];
        yield 'wrong mode' => ['mode','payment'];
        yield 'wrong session' => ['id','cs_test_other'];
    }

    #[DataProvider('mismatches')]
    public function testRejectsMismatch(string $field, mixed $value): void
    {
        $this->expectException(\DomainException::class);
        StripeCheckoutCompletionPolicy::assertMatches(array_replace($this->session(),[$field=>$value]),$this->attempt(),$this->target(),'cs_test_example');
    }

    public function testWrongReservationIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        StripeCheckoutCompletionPolicy::assertMatches($this->session(),array_replace($this->attempt(),['session_id'=>'cs_test_other']),$this->target(),'cs_test_example');
    }
}
