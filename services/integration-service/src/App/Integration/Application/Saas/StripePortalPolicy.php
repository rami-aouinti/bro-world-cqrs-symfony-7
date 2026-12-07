<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final class StripePortalPolicy
{
    public static function validatedUrl(array $session, string $customerId): string
    {
        $url = $session['url'] ?? null;
        $parts = is_string($url) ? parse_url($url) : false;
        if (($session['object'] ?? null) !== 'billing_portal.session'
            || ($session['livemode'] ?? null) !== false
            || ($session['customer'] ?? null) !== $customerId
            || !$parts || ($parts['scheme'] ?? null) !== 'https'
            || ($parts['host'] ?? null) !== 'billing.stripe.com'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || !filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \DomainException('Unexpected sandbox billing portal response.');
        }

        return $url;
    }
}
