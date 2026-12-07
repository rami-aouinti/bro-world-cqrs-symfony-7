<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final readonly class VerifiedDirectoryIdentity
{
    public function __construct(public string $issuer,public string $subject)
    {
        TenantContext::validateIdentity($issuer,$subject);
    }

    public static function email(string $value): string
    {
        $email=trim($value);
        if (strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)||preg_match('/[\x00-\x20\x7f]/',$email)) {
            throw new \InvalidArgumentException('Invalid recipient email.');
        }
        return $email;
    }

    // Only accept one exact, enabled and email-verified Keycloak user.
    public static function fromUsers(string $issuer,string $email,array $users): self
    {
        $email=self::email($email);
        if (!array_is_list($users)||count($users)!==1) {
            throw new \DomainException('Recipient unavailable.');
        }
        $user=$users[0];
        if (!is_array($user)||($user['enabled']??null)!==true||($user['emailVerified']??null)!==true
            ||!is_string($user['email']??null)||strcasecmp($user['email'],$email)!==0
            ||!is_string($user['id']??null)||!\Ramsey\Uuid\Uuid::isValid($user['id'])) {
            throw new \DomainException('Recipient unavailable.');
        }
        return new self($issuer,$user['id']);
    }
}
