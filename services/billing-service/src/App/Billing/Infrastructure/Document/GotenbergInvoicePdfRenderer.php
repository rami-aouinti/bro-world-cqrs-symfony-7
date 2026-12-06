<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Document;

use App\Billing\Application\Document\InvoicePdfRenderer;
use App\Billing\Application\Invoice\InvoiceView;
use CURLStringFile;
use NumberFormatter;

final readonly class GotenbergInvoicePdfRenderer implements InvoicePdfRenderer
{
    public function __construct(private string $endpoint)
    {
    }

    public function render(InvoiceView $invoice): string
    {
        if ($this->endpoint === '') {
            throw new \RuntimeException('Invoice PDF renderer is not configured');
        }
        $curl = curl_init(rtrim($this->endpoint, '/').'/forms/chromium/convert/html');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                'files' => new CURLStringFile($this->html($invoice), 'index.html', 'text/html'),
            ],
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_MAXFILESIZE => 10 * 1024 * 1024,
        ]);
        $pdf = curl_exec($curl);
        if (!is_string($pdf) || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200 || !str_starts_with($pdf, '%PDF-')) {
            throw new \RuntimeException('Invoice PDF rendering failed');
        }

        return $pdf;
    }

    private function html(InvoiceView $invoice): string
    {
        $snapshot = $invoice->snapshot;
        $currency = $this->escape($snapshot['currency']);
        $scale = new NumberFormatter('en_US', NumberFormatter::CURRENCY);
        $scale->setTextAttribute(NumberFormatter::CURRENCY_CODE, $snapshot['currency']);
        $digits = (int) $scale->getAttribute(NumberFormatter::FRACTION_DIGITS);
        $number = $this->escape($invoice->number);
        $date = $this->escape((new \DateTimeImmutable($invoice->issuedAt))->format('d M Y'));
        $order = $this->escape($invoice->orderId);
        $seller = $this->party($snapshot['seller']);
        $brand = $this->escape($snapshot['seller']['name']);
        $buyer = $this->party($snapshot['buyer']);
        $rows = '';
        foreach ($snapshot['lines'] as $line) {
            $description = $this->escape($line['description']);
            $quantity = (int) $line['quantity'];
            $net = $this->decimal((int) $line['net_minor'], $digits);
            $rate = $this->decimal((int) $line['tax_basis_points'], 2);
            $tax = $this->decimal((int) $line['tax_minor'], $digits);
            $lineTotal = $this->decimal((int) $line['net_minor'] + (int) $line['tax_minor'], $digits);
            $rows .= "<tr><td>$description</td><td>$quantity</td><td>$net</td><td>$rate%</td><td>$tax</td><td>$lineTotal</td></tr>";
        }
        $net = $this->decimal((int) $snapshot['net_minor'], $digits);
        $tax = $this->decimal((int) $snapshot['tax_minor'], $digits);
        $gross = $this->decimal((int) $snapshot['gross_minor'], $digits);

        $savings = '';
        if (($snapshot['discount_gross_minor'] ?? 0) > 0) {
            $regular = $this->decimal((int) $snapshot['regular_gross_minor'], $digits);
            $discount = $this->decimal((int) $snapshot['discount_gross_minor'], $digits);
            $savings = "<div class=\"total-row\"><span>Before discounts (incl. VAT)</span><strong>$regular $currency</strong></div><div class=\"total-row\"><span>Discounts (incl. VAT)</span><strong>− $discount $currency</strong></div>";
        }

        return <<<HTML
<!doctype html>
<html lang="en"><meta charset="utf-8"><title>Invoice $number</title>
<style>
@page { size: A4; margin: 15mm; }
* { box-sizing: border-box; }
body { font: 10pt Arial, sans-serif; color: #17243b; margin: 0; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #203957; padding-bottom: 20px; gap: 20px; }
.brand { font-size: 19pt; font-weight: 700; letter-spacing: -.5px; overflow-wrap: anywhere; max-width: 55%; }
.kicker { text-transform: uppercase; letter-spacing: 1.7px; color: #506078; font-size: 8pt; font-weight: bold; margin-bottom: 8px; }
h1 { margin: 0 0 8px; font-size: 27pt; font-weight: 700; }
.meta { text-align: right; } .meta div { margin: 4px 0; }
.order { font-size: 8pt; color: #506078; margin: 14px 0 24px; overflow-wrap: anywhere; }
section { display: flex; gap: 18px; margin-bottom: 24px; }
section > div { flex: 1; background: #f3f6fa; padding: 14px; border-radius: 6px; overflow-wrap: anywhere; line-height: 1.55; }
h2 { font-size: 9pt; margin: 0 0 9px; color: #40546d; text-transform: uppercase; letter-spacing: 1px; }
table { border-collapse: collapse; width: 100%; }
thead { display: table-header-group; } th { background: #203957; color: white; font-size: 8pt; font-weight: bold; }
th, td { padding: 10px 7px; text-align: right; border-bottom: 1px solid #e1e6ed; font-variant-numeric: tabular-nums; }
th:first-child, td:first-child { text-align: left; width: 37%; overflow-wrap: anywhere; }
tr { break-inside: avoid; } tbody tr:nth-child(even) { background: #f7f9fc; }
.totals { margin: 24px 0 0 auto; width: 48%; break-inside: avoid; }
.total-row { display: flex; justify-content: space-between; padding: 9px 10px; border-bottom: 1px solid #e1e6ed; }
.grand { background: #203957; color: white; padding: 14px 10px; font-size: 14pt; font-weight: 700; }
footer { margin-top: 32px; border-top: 1px solid #d5dde7; padding-top: 12px; color: #506078; font-size: 9pt; line-height: 1.5; break-inside: avoid; }
</style>
<header><div class="brand"><div class="kicker">Billing document</div>$brand</div><div class="meta"><h1>INVOICE</h1><div><strong>$number</strong></div><div>Issue date: $date</div><div>Currency: $currency</div></div></header>
<p class="order">Order reference: $order</p>
<section><div><h2>Issued by</h2>$seller</div><div><h2>Bill to</h2>$buyer</div></section>
<table><thead><tr><th>Item / description</th><th>Qty</th><th>Net ($currency)</th><th>VAT rate</th><th>VAT ($currency)</th><th>Total ($currency)</th></tr></thead><tbody>$rows</tbody></table>
<div class="totals">$savings<div class="total-row"><span>Subtotal (excl. VAT)</span><strong>$net $currency</strong></div><div class="total-row"><span>VAT</span><strong>$tax $currency</strong></div><div class="total-row grand"><span>Invoice total</span><span>$gross $currency</span></div></div>
<footer>Thank you for your order.<br>Please retain this invoice for your records. All amounts are stated in $currency.</footer>
</html>
HTML;
    }

    /** @param array<string, mixed> $party */
    private function party(array $party): string
    {
        $address = [$party['name'], $party['address'], $party['postal_code'].' '.$party['city'], $party['country']];
        if ($party['tax_id'] !== null) {
            $address[] = 'Tax ID: '.$party['tax_id'];
        }

        return implode('<br>', array_map($this->escape(...), $address));
    }

    private function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function decimal(int $minor, int $digits): string
    {
        $factor = 10 ** $digits;
        return $digits === 0
            ? (string) $minor
            : intdiv($minor, $factor).'.'.str_pad((string) ($minor % $factor), $digits, '0', STR_PAD_LEFT);
    }
}
