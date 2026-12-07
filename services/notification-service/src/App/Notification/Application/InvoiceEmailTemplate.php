<?php

declare(strict_types=1);

namespace App\Notification\Application;

final class InvoiceEmailTemplate
{
    /** @return array{subject: string, text: string, html: string} */
    public static function render(string $number, bool $paymentConfirmed, string $shopOrigin, string $locale = 'en'): array
    {
        $parts = parse_url($shopOrigin);
        if (!is_array($parts) || !in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || !in_array($parts['path'] ?? '', ['', '/'], true)
            || !filter_var($shopOrigin, FILTER_VALIDATE_URL)) {
            throw new \RuntimeException('Configure the Store origin for invoice notifications');
        }
        if (!preg_match('/^[A-Za-z0-9_-]{1,32}$/D', $number)) {
            throw new \InvalidArgumentException('Invalid invoice number');
        }

        $copy = [
            'en' => ['Payment successful', 'Your invoice', 'Thank you for your order. Your payment was confirmed.', 'Your invoice is available in your account.', 'View your invoices', 'Invoice number', 'Your invoice is attached as a PDF.', 'Sign in to your account to view and download it.'],
            'de' => ['Zahlung erfolgreich', 'Ihre Rechnung', 'Vielen Dank für Ihre Bestellung. Ihre Zahlung wurde bestätigt.', 'Ihre Rechnung steht in Ihrem Konto bereit.', 'Rechnungen anzeigen', 'Rechnungsnummer', 'Ihre Rechnung ist als PDF beigefügt.', 'Melden Sie sich an, um sie anzusehen und herunterzuladen.'],
            'fr' => ['Paiement confirmé', 'Votre facture', 'Merci pour votre commande. Votre paiement a été confirmé.', 'Votre facture est disponible dans votre compte.', 'Voir mes factures', 'Numéro de facture', 'Votre facture est jointe au format PDF.', 'Connectez-vous pour la consulter et la télécharger.'],
            'ar' => ['تم تأكيد الدفع', 'فاتورتك', 'شكرًا لطلبك. تم تأكيد الدفع.', 'فاتورتك متاحة في حسابك.', 'عرض الفواتير', 'رقم الفاتورة', 'فاتورتك مرفقة بصيغة PDF.', 'سجّل الدخول للاطلاع عليها وتنزيلها.'],
        ];
        $locale = isset($copy[$locale]) ? $locale : 'en';
        [$paid, $invoice, $thanks, $available, $cta, $reference, $attachment, $signIn] = $copy[$locale];
        $title = $paymentConfirmed ? $paid : $invoice;
        $intro = $paymentConfirmed ? $thanks : $available;
        $url = rtrim($shopOrigin, '/') . '/profile?tab=invoices';
        $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $direction = $locale === 'ar' ? 'rtl' : 'ltr';
        $align = $locale === 'ar' ? 'right' : 'left';

        $html = '<!doctype html><html lang="' . $locale . '" dir="' . $direction . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $escape($title) . '</title></head>'
            . '<body style="margin:0;background:#f1f5f9;color:#172033;font-family:Arial,sans-serif">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:24px 12px">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border-radius:16px;overflow:hidden">'
            . '<tr><td style="background:#172033;color:#ffffff;padding:24px;font-size:22px;font-weight:bold;text-align:center">BRO WORLD</td></tr>'
            . '<tr><td style="padding:32px 24px;text-align:' . $align . '">'
            . '<h1 style="font-size:26px;margin:0 0 16px">' . $escape($title) . '</h1>'
            . '<p style="font-size:16px;line-height:1.6">' . $escape($intro) . '</p>'
            . '<div style="background:#f1f5f9;padding:16px;border-radius:8px;margin:24px 0"><div style="font-size:13px;color:#475569">' . $escape($reference) . '</div><strong dir="ltr" style="font-size:20px">' . $escape($number) . '</strong></div>'
            . '<p style="font-size:15px;line-height:1.6">' . $escape($attachment) . ' ' . $escape($signIn) . '</p>'
            . '<p style="margin:28px 0"><a href="' . $escape($url) . '" style="display:inline-block;background:#4338ca;color:#ffffff;text-decoration:none;padding:14px 22px;border-radius:8px;font-weight:bold">' . $escape($cta) . '</a></p>'
            . '<p dir="ltr" style="font-size:12px;overflow-wrap:anywhere;color:#475569">' . $escape($url) . '</p>'
            . '</td></tr></table></td></tr></table></body></html>';

        return [
            'subject' => $title . ' – ' . $number,
            'text' => $intro . "\n\n" . $reference . ': ' . $number . "\n" . $attachment . "\n" . $signIn . "\n" . $url,
            'html' => $html,
        ];
    }
}
