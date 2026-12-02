<?php
declare(strict_types=1);
namespace App\Commerce\Billing;
use App\Shared\Contract\Billing\InvoiceSnapshotPayload;

/** Explicitly configured single-country, single-rate demonstration policy. */
final readonly class AutomaticInvoiceSnapshot
{
    public function __construct(private string $policyJson) {}
    public function enabled(): bool { return trim($this->policyJson) !== ''; }
    public function build(string $id, string $owner, string $currency, array $items, int $gross, array $buyer): array
    {
        $policy = json_decode($this->policyJson, true, 32, JSON_THROW_ON_ERROR);
        $rate = $policy['tax_basis_points'] ?? null;
        if (!is_int($rate) || $rate < 0 || $rate > 10000 || !is_array($policy['seller'] ?? null)
            || !in_array($currency, ['EUR', 'USD', 'GBP'], true)
            || ($policy['country'] ?? null) !== ($buyer['country'] ?? null)
            || ($policy['seller']['country'] ?? null) !== ($buyer['country'] ?? null)) {
            throw new \InvalidArgumentException('Billing policy does not cover this order');
        }
        $remainingBase = array_sum(array_map(static fn(array $line): int => $line['cents'] * $line['quantity'], $items));
        if ($gross < 0 || $gross > $remainingBase || $remainingBase <= 0) {
            throw new \InvalidArgumentException('Invalid invoice gross amount');
        }
        $remainingGross = $gross;
        $lines = [];
        foreach ($items as $item) {
            $base = $item['cents'] * $item['quantity'];
            $lineGross = intdiv($remainingGross * $base, $remainingBase);
            $remainingBase -= $base;
            $remainingGross -= $lineGross;
            $net = intdiv($lineGross * 10000, 10000 + $rate);
            while ($net + intdiv($net * $rate + 5000, 10000) < $lineGross) ++$net;
            if ($net + intdiv($net * $rate + 5000, 10000) !== $lineGross) {
                throw new \InvalidArgumentException('Invoice tax rounding requires manual review');
            }
            $lines[] = ['description'=>$item['name'],'quantity'=>$item['quantity'],'net_minor'=>$net,'tax_basis_points'=>$rate];
        }
        $input = ['owner_hash'=>$owner,'currency'=>$currency,'expected_gross_minor'=>$gross,'seller'=>$policy['seller'],'buyer'=>$buyer,'lines'=>$lines];
        InvoiceSnapshotPayload::fromArray($id, $input);
        return $input;
    }
}
