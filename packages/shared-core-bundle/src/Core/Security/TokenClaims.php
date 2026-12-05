<?php
declare(strict_types=1);
namespace BroWorld\Core\Security;

use Symfony\Component\Security\Core\Exception\BadCredentialsException;

final class TokenClaims
{
    private const ROLES = [
        'catalog.read' => 'ROLE_CATALOG_READ',
        'catalog.write' => 'ROLE_CATALOG_WRITE',
        'inventory.read' => 'ROLE_INVENTORY_READ',
        'inventory.write' => 'ROLE_INVENTORY_WRITE',
        'users.profile' => 'ROLE_USER_PROFILE',
        'platform.admin' => 'ROLE_PLATFORM_ADMIN',
        'newsletter.notify' => 'ROLE_NEWSLETTER_NOTIFY',
        'newsletter.consent.check' => 'ROLE_NEWSLETTER_CONSENT_CHECK',
    ];

    public static function user(array $claims, string $issuer, string $audience, int $now): TokenUser
    {
        $aud = $claims['aud'] ?? [];
        $aud = is_string($aud) ? [$aud] : $aud;
        $sub = $claims['sub'] ?? null;
        $type = $claims['typ'] ?? $claims['token_type'] ?? null;
        if (($claims['active'] ?? null) !== true
            || ($claims['iss'] ?? null) !== $issuer
            || !is_array($aud) || !in_array($audience, $aud, true)
            || !is_string($sub) || $sub === '' || strlen($sub) > 255
            || !is_int($claims['exp'] ?? null) || $claims['exp'] <= $now
            || (isset($claims['nbf']) && (!is_int($claims['nbf']) || $claims['nbf'] > $now))
            || !is_string($type) || strtolower($type) !== 'bearer') {
            throw new BadCredentialsException('Invalid access token.');
        }
        $roles = ['ROLE_USER'];
        $realmRoles = $claims['realm_access']['roles'] ?? [];
        if (!is_array($realmRoles)) { throw new BadCredentialsException('Invalid token roles.'); }
        foreach ($realmRoles as $role) {
            if (is_string($role) && isset(self::ROLES[$role])) { $roles[] = self::ROLES[$role]; }
        }
        $email = ($claims['email_verified'] ?? false) === true
            && is_string($claims['email'] ?? null) && filter_var($claims['email'], FILTER_VALIDATE_EMAIL)
            ? $claims['email'] : null;
        return new TokenUser($issuer, $sub, $email, array_values(array_unique($roles)));
    }
}
