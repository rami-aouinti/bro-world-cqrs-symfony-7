<?php
declare(strict_types=1);
namespace BroWorld\Core\Security;

use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/** Online token validation: Keycloak remains the signing and revocation authority. */
final readonly class KeycloakTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        private string $introspectionUrl,
        private string $issuer,
        private string $audience,
        private string $clientId,
        private string $clientSecret,
        private bool $allowHttp = false,
    ) {}

    public function getUserBadgeFrom(string $accessToken): UserBadge
    {
        $scheme = parse_url($this->introspectionUrl, PHP_URL_SCHEME);
        if (($scheme !== 'https' && !($this->allowHttp && $scheme === 'http'))
            || $this->clientId === '' || $this->clientSecret === ''
            || $accessToken === '' || strlen($accessToken) > 16384) {
            throw new BadCredentialsException('Access token validation unavailable.');
        }
        $handle = curl_init($this->introspectionUrl);
        if ($handle === false) { throw new BadCredentialsException('Token validation unavailable.'); }
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['token' => $accessToken, 'token_type_hint' => 'access_token']),
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_USERPWD => $this->clientId.':'.$this->clientSecret,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => $this->allowHttp ? CURLPROTO_HTTP | CURLPROTO_HTTPS : CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT_MS => 1000,
            CURLOPT_TIMEOUT_MS => 3000,
        ]);
        try {
            $body = curl_exec($handle);
            if (!is_string($body) || strlen($body) > 65536 || curl_getinfo($handle, CURLINFO_HTTP_CODE) !== 200) {
                throw new BadCredentialsException('Token validation failed.');
            }
            $claims = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($claims)) { throw new BadCredentialsException('Invalid token response.'); }
            $user = TokenClaims::user($claims, $this->issuer, $this->audience, time());
            return new UserBadge($user->getUserIdentifier(), static fn () => $user);
        } catch (\JsonException) {
            throw new BadCredentialsException('Invalid token response.');
        } finally {
            curl_close($handle);
        }
    }
}
