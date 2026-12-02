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
        $date = $this->escape($invoice->issuedAt);
        $order = $this->escape($invoice->orderId);
        $seller = $this->party($snapshot['seller']);
        $buyer = $this->party($snapshot['buyer']);
        $rows = '';
        foreach ($snapshot['lines'] as $line) {
            $description = $this->escape($line['description']);
            $quantity = (int) $line['quantity'];
            $net = $this->decimal((int) $line['net_minor'], $digits);
            $rate = $this->decimal((int) $line['tax_basis_points'], 2);
            $tax = $this->decimal((int) $line['tax_minor'], $digits);
            $rows .= "<tr><td>$description</td><td>$quantity</td><td>$net</td><td>$rate%</td><td>$tax</td></tr>";
        }
        $net = $this->decimal((int) $snapshot['net_minor'], $digits);
        $tax = $this->decimal((int) $snapshot['tax_minor'], $digits);
        $gross = $this->decimal((int) $snapshot['gross_minor'], $digits);

        return <<<HTML
<!doctype html>
<html lang="en"><meta charset="utf-8"><title>Invoice $number</title>
<style>
@page { size: A4; margin: 16mm; }
body { font: 11pt sans-serif; color: #172033; }
section { display: flex; gap: 24px; }
section > div { flex: 1; overflow-wrap: anywhere; }
table { border-collapse: collapse; width: 100%; margin-top: 24px; }
th, td { padding: 8px; border-bottom: 1px solid #ccd4df; text-align: right; }
th:first-child, td:first-child { text-align: left; width: 48%; overflow-wrap: anywhere; }
tr, footer { break-inside: avoid; }
footer { margin-top: 20px; text-align: right; }
</style>
<h1>Invoice $number</h1>
<p>Issued $date<br>Order $order</p>
<section><div><h2>Seller</h2>$seller</div><div><h2>Bill to</h2>$buyer</div></section>
<table><thead><tr><th>Description</th><th>Qty</th><th>Net ($currency)</th><th>VAT rate</th><th>VAT ($currency)</th></tr></thead>
<tbody>$rows</tbody></table>
<footer>Net $net $currency<br>VAT $tax $currency<br><strong>Total $gross $currency</strong></footer>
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
