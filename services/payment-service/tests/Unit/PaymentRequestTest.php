<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Commerce\PaymentRequest;
use PHPUnit\Framework\TestCase;

final class PaymentRequestTest extends TestCase
{
    private const ID = '15eab25a-6178-434f-8c15-94bca7361bf3';

    private function data(): array
    {
        return ['owner_hash' => str_repeat('a', 64), 'cents' => 1000, 'currency' => 'EUR', 'choice' => 'approve'];
    }

    public function testAuthorization(): void
    {
        self::assertSame('authorized', PaymentRequest::fromArray(self::ID, $this->data())->status());
    }

    public function testDecline(): void
    {
        self::assertSame('declined', PaymentRequest::fromArray(self::ID, array_replace($this->data(), ['choice' => 'decline']))->status());
    }

    public function testExactRetryAndConflicts(): void
    {
        $request = PaymentRequest::fromArray(self::ID, $this->data());
        $row = ['owner_hash' => str_repeat('a', 64), 'cents' => '1000', 'currency' => 'EUR', 'status' => 'authorized'];
        self::assertTrue($request->matches($row));
        foreach (['cents' => 999, 'currency' => 'USD', 'owner_hash' => str_repeat('b', 64), 'status' => 'declined'] as $key => $value) {
            self::assertFalse($request->matches(array_replace($row, [$key => $value])));
        }
    }

    public function testInvalidAmount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PaymentRequest::fromArray(self::ID, array_replace($this->data(), ['cents' => 0]));
    }

    public function testFloatRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PaymentRequest::fromArray(self::ID, array_replace($this->data(), ['cents' => 10.5]));
    }

    public function testInvalidCurrency(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PaymentRequest::fromArray(self::ID, array_replace($this->data(), ['currency' => 'XXX']));
    }
}
