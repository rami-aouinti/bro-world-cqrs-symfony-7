<?php

declare(strict_types=1);

namespace App\Notification\Application;

final class TransactionalEmailLibrary
{
    public const TYPES = ['payment', 'invoice', 'order', 'shipping', 'refund', 'welcome'];

    /** @return array{subject: string, text: string, html: string} */
    public static function render(string $type, string $locale, string $shopOrigin, string $reference = ''): array
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException('Unknown email template');
        }
        if (in_array($type, ['payment', 'invoice'], true)) {
            return InvoiceEmailTemplate::render($reference, $type === 'payment', $shopOrigin, $locale);
        }

        $parts = parse_url($shopOrigin);
        if (!is_array($parts) || !in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || !in_array($parts['path'] ?? '', ['', '/'], true)
            || !filter_var($shopOrigin, FILTER_VALIDATE_URL)) {
            throw new \RuntimeException('Configure the Store origin for notifications');
        }
        if ($type !== 'welcome' && !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $reference)) {
            throw new \InvalidArgumentException('Invalid order reference');
        }

        $translations = [
            'en' => [
                'order' => ['Order confirmed', 'Thank you for your order. You can review its details in your account.'],
                'shipping' => ['Your order has shipped', 'Your order is on its way. Visit your account for the latest information.'],
                'refund' => ['Refund confirmed', 'Your refund has been confirmed. Check your account for details.'],
                'welcome' => ['Welcome to Bro World', 'Your account is ready. Discover our store.'],
                'reference' => 'Order reference', 'cta' => 'View your account',
            ],
            'de' => [
                'order' => ['Bestellung bestätigt', 'Vielen Dank für Ihre Bestellung. Die Details finden Sie in Ihrem Konto.'],
                'shipping' => ['Ihre Bestellung wurde versandt', 'Ihre Bestellung ist unterwegs. Aktuelle Informationen finden Sie in Ihrem Konto.'],
                'refund' => ['Erstattung bestätigt', 'Ihre Erstattung wurde bestätigt. Details finden Sie in Ihrem Konto.'],
                'welcome' => ['Willkommen bei Bro World', 'Ihr Konto ist bereit. Entdecken Sie unseren Shop.'],
                'reference' => 'Bestellreferenz', 'cta' => 'Zum Kundenkonto',
            ],
            'fr' => [
                'order' => ['Commande confirmée', 'Merci pour votre commande. Retrouvez ses détails dans votre compte.'],
                'shipping' => ['Votre commande a été expédiée', 'Votre commande est en route. Consultez votre compte pour les dernières informations.'],
                'refund' => ['Remboursement confirmé', 'Votre remboursement a été confirmé. Consultez votre compte pour les détails.'],
                'welcome' => ['Bienvenue chez Bro World', 'Votre compte est prêt. Découvrez notre boutique.'],
                'reference' => 'Référence de commande', 'cta' => 'Accéder à mon compte',
            ],
            'ar' => [
                'order' => ['تم تأكيد الطلب', 'شكرًا لطلبك. يمكنك مراجعة التفاصيل في حسابك.'],
                'shipping' => ['تم شحن طلبك', 'طلبك في الطريق. راجع حسابك للاطلاع على آخر المعلومات.'],
                'refund' => ['تم تأكيد الاسترداد', 'تم تأكيد استرداد المبلغ. راجع حسابك للتفاصيل.'],
                'welcome' => ['مرحبًا بك في Bro World', 'حسابك جاهز. اكتشف متجرنا.'],
                'reference' => 'مرجع الطلب', 'cta' => 'عرض حسابك',
            ],
        ];
        $locale = isset($translations[$locale]) ? $locale : 'en';
        $copy = $translations[$locale];
        [$title, $intro] = $copy[$type];
        $url = rtrim($shopOrigin, '/') . '/profile';
        $ref = $type === 'welcome' ? '' : $reference;
        $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $direction = $locale === 'ar' ? 'rtl' : 'ltr';
        $html = '<!doctype html><html lang="' . $locale . '" dir="' . $direction . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $escape($title) . '</title></head>'
            . '<body style="margin:0;background:#f1f5f9;color:#172033;font-family:Arial,sans-serif"><table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:24px 12px"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#fff">'
            . '<tr><td style="background:#172033;color:#fff;text-align:center;padding:24px;font-size:22px;font-weight:bold">BRO WORLD</td></tr><tr><td style="padding:32px 24px"><h1 style="font-size:26px">' . $escape($title) . '</h1><p style="line-height:1.6">' . $escape($intro) . '</p>'
            . ($ref === '' ? '' : '<p style="background:#f1f5f9;padding:16px">' . $escape($copy['reference']) . ': <strong dir="ltr">' . $escape($ref) . '</strong></p>')
            . '<p style="margin:28px 0"><a style="display:inline-block;background:#4338ca;color:#fff;padding:14px 22px;text-decoration:none;border-radius:8px" href="' . $escape($url) . '">' . $escape($copy['cta']) . '</a></p><p dir="ltr" style="font-size:12px;overflow-wrap:anywhere">' . $escape($url) . '</p></td></tr></table></td></tr></table></body></html>';

        return [
            'subject' => $title . ($ref === '' ? '' : ' – ' . $ref),
            'text' => $intro . ($ref === '' ? '' : "\n\n" . $copy['reference'] . ': ' . $ref) . "\n\n" . $copy['cta'] . ': ' . $url,
            'html' => $html,
        ];
    }
}
