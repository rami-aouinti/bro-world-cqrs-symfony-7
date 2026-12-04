<?php

declare(strict_types=1);

namespace Tests;

use App\Billing\Domain\Invoice\InvoiceSnapshot;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class InvoiceSnapshotTest extends TestCase
{
    private const ORDER = '1a78e313-1234-4567-8123-123456789abc';

    public function testRoundsHalfUpPerLineAndNormalizesIdempotencyFingerprint(): void
    {
        $payload = $this->payload();
        $first = InvoiceSnapshot::fromArray(self::ORDER, $payload);
        $same = InvoiceSnapshot::fromArray(strtoupper(self::ORDER), array_reverse($payload, true));
        $payload['lines'][0]['description'] = 'Different product';
        $different = InvoiceSnapshot::fromArray(self::ORDER, $payload);

        self::assertSame(1, $first->data['tax_minor']);
        self::assertSame(4, $first->data['gross_minor']);
        self::assertSame($first->fingerprint(), $same->fingerprint());
        self::assertNotSame($first->fingerprint(), $different->fingerprint());
    }

    public function testGrossInclusiveRoundingAndReplay(): void
    {
        $payload=$this->payload();
        $payload['lines'][0]=['description'=>'Product','quantity'=>1,'net_minor'=>1003,'tax_basis_points'=>1900,'gross_minor'=>1193];
        $payload['expected_gross_minor']=1193;
        $first=InvoiceSnapshot::fromArray(self::ORDER,$payload);
        self::assertSame(190,$first->data['tax_minor']);
        self::assertSame(1193,$first->data['gross_minor']);
        $payload['lines']=$first->data['lines'];
        self::assertSame($first->fingerprint(),InvoiceSnapshot::fromArray(self::ORDER,$payload)->fingerprint());
    }

    public function testRejectsManipulatedGrossInclusiveTax(): void
    {
        $payload=$this->payload();
        $payload['lines'][0]=['description'=>'Product','quantity'=>1,'net_minor'=>1002,'tax_basis_points'=>1900,'gross_minor'=>1193];
        $payload['expected_gross_minor']=1193;
        $this->expectException(InvalidArgumentException::class);
        InvoiceSnapshot::fromArray(self::ORDER,$payload);
    }

    public function testRejectsMismatchedGrossTotal(): void
    {
        $payload = $this->payload();
        $payload['expected_gross_minor'] = 3;

        $this->expectException(InvalidArgumentException::class);
        InvoiceSnapshot::fromArray(self::ORDER, $payload);
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        $party = ['name' => 'Example', 'address' => 'Example 1', 'postal_code' => '50859', 'city' => 'Köln', 'country' => 'DE'];

        return [
            'owner_hash' => str_repeat('a', 64),
            'seller' => $party,
            'buyer' => $party,
            'currency' => 'EUR',
            'lines' => [['description' => 'Product', 'quantity' => 1, 'net_minor' => 3, 'tax_basis_points' => 1900]],
            'expected_gross_minor' => 4,
        ];
    }
}
