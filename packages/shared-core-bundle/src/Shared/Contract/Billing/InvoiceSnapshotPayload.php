<?php

declare(strict_types=1);

namespace App\Shared\Contract\Billing;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

final readonly class InvoiceSnapshotPayload
{
    /** @param array<string, mixed> $data */
    private function __construct(public string $orderId, public string $ownerHash, public array $data)
    {
    }

    /** @param array<string, mixed> $input */
    public static function fromArray(string $orderId, array $input): self
    {
        $owner = $input['owner_hash'] ?? null;
        $currency = $input['currency'] ?? null;
        $lines = $input['lines'] ?? null;
        if (!Uuid::isValid($orderId) || !is_string($owner) || !preg_match('/\A[a-f0-9]{64}\z/', $owner)
            || !is_string($currency) || !preg_match('/\A[A-Z]{3}\z/', $currency)
            || !is_array($lines) || !array_is_list($lines) || count($lines) < 1 || count($lines) > 200
        ) {
            throw new InvalidArgumentException('Invalid invoice snapshot');
        }

        $normalized = [];
        $net = $tax = 0;
        foreach ($lines as $line) {
            if (!is_array($line)) {
                throw new InvalidArgumentException('Invalid invoice line');
            }
            $quantity = self::integer($line, 'quantity', 1, 100000);
            $lineNet = self::integer($line, 'net_minor', 0, 1000000000);
            $rate = self::integer($line, 'tax_basis_points', 0, 10000);
            $legacyTax = intdiv($lineNet * $rate + 5000, 10000);
            $lineTax = $legacyTax;
            // Gross-inclusive prices are authoritative when explicitly supplied.
            // Legacy net-based snapshots retain their original calculation and fingerprint.
            if (array_key_exists('gross_minor', $line)) {
                $lineGross = self::integer($line, 'gross_minor', 0, 2000000000);
                $lineTax = self::taxFromGross($lineGross, $rate);
                if ($lineNet !== $lineGross - $lineTax) {
                    throw new InvalidArgumentException('Invoice line net does not match gross-inclusive tax');
                }
                if (array_key_exists('tax_minor', $line) && $line['tax_minor'] !== $lineTax) {
                    throw new InvalidArgumentException('Invoice line tax does not match gross-inclusive tax');
                }
            }
            $normalizedLine = [
                'description' => self::label($line['description'] ?? null, 'description', 200),
                'quantity' => $quantity,
                'net_minor' => $lineNet,
                'tax_basis_points' => $rate,
                'tax_minor' => $lineTax,
            ];
            // Keep the explicit gross only where required for lossless replay.
            if ($lineTax !== $legacyTax) {
                $normalizedLine['gross_minor'] = $lineNet + $lineTax;
            }
            $normalized[] = $normalizedLine;
            $net += $lineNet;
            $tax += $lineTax;
        }

        if (self::integer($input, 'expected_gross_minor', 0, 400000000000) !== $net + $tax) {
            throw new InvalidArgumentException('Invoice gross total does not match the snapshot');
        }

        $discount = [];
        if (array_key_exists('regular_gross_minor', $input)) {
            $regular = self::integer($input, 'regular_gross_minor', $net + $tax, 400000000000);
            $discount = ['regular_gross_minor' => $regular, 'discount_gross_minor' => $regular - $net - $tax];
        }
        return new self(strtolower($orderId), $owner, [
            'currency' => $currency,
            'seller' => self::party($input['seller'] ?? null),
            'buyer' => self::party($input['buyer'] ?? null),
            'lines' => $normalized,
            'net_minor' => $net,
            'tax_minor' => $tax,
            'gross_minor' => $net + $tax,
        ] + $discount);
    }

    public static function taxFromGross(int $gross, int $rate): int
    {
        if ($gross < 0 || $gross > 2000000000 || $rate < 0 || $rate > 10000) {
            throw new InvalidArgumentException('Invalid gross-inclusive tax parameters');
        }
        $denominator = 10000 + $rate;
        return intdiv($gross * $rate + intdiv($denominator, 2), $denominator);
    }

    /** @return array<string, string|null> */
    private static function party(mixed $value): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException('Invalid billing party');
        }
        $country = $value['country'] ?? null;
        if (!is_string($country) || !preg_match('/\A[A-Z]{2}\z/', $country)) {
            throw new InvalidArgumentException('Invalid billing country');
        }

        return [
            'name' => self::label($value['name'] ?? null, 'name', 200),
            'address' => self::label($value['address'] ?? null, 'address', 240),
            'postal_code' => self::label($value['postal_code'] ?? null, 'postal_code', 24),
            'city' => self::label($value['city'] ?? null, 'city', 100),
            'country' => $country,
            'tax_id' => isset($value['tax_id']) ? self::label($value['tax_id'], 'tax_id', 40) : null,
        ];
    }

    private static function label(mixed $value, string $field, int $max): string
    {
        if (!is_string($value) || trim($value) === '' || strlen(trim($value)) > $max) {
            throw new InvalidArgumentException('Invalid '.$field);
        }

        return trim($value);
    }

    /** @param array<mixed> $input */
    private static function integer(array $input, string $key, int $min, int $max): int
    {
        $value = $input[$key] ?? null;
        if (!is_int($value) || $value < $min || $value > $max) {
            throw new InvalidArgumentException('Invalid '.$key);
        }

        return $value;
    }
}
