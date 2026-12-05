<?php
declare(strict_types=1);
use BroWorld\Core\Security\TokenClaims;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
final class TokenClaimsTest extends TestCase
{
    private function claims(): array
    {
        return ['active'=>true,'iss'=>'https://auth.example/realms/bro-world','aud'=>['bro-world-api'],
            'sub'=>'user-1','typ'=>'Bearer','exp'=>200,'realm_access'=>['roles'=>['catalog.read','unknown']]];
    }
    public function testValidToken(): void
    {
        $user=TokenClaims::user($this->claims(),'https://auth.example/realms/bro-world','bro-world-api',100);
        self::assertSame(['ROLE_USER','ROLE_CATALOG_READ'],$user->getRoles());
        self::assertSame('user-1',$user->getUserIdentifier());
    }
    public function testNewsletterRolesAreNotAdmin(): void
    {
        $claims=$this->claims();
        $claims['realm_access']['roles']=['newsletter.notify','newsletter.consent.check'];
        $user=TokenClaims::user($claims,'https://auth.example/realms/bro-world','bro-world-api',100);
        self::assertSame(['ROLE_USER','ROLE_NEWSLETTER_NOTIFY','ROLE_NEWSLETTER_CONSENT_CHECK'],$user->getRoles());
    }
    public function testWrongAudienceIsRejected(): void
    {
        $this->expectException(BadCredentialsException::class);
        TokenClaims::user($this->claims(),'https://auth.example/realms/bro-world','other-api',100);
    }
    public function testExpiredTokenIsRejected(): void
    {
        $this->expectException(BadCredentialsException::class);
        TokenClaims::user($this->claims(),'https://auth.example/realms/bro-world','bro-world-api',200);
    }
    public function testWrongIssuerIsRejected(): void
    {
        $this->expectException(BadCredentialsException::class);
        TokenClaims::user($this->claims(),'https://different.example/realms/bro-world','bro-world-api',100);
    }
    public function testInactiveTokenIsRejected(): void
    {
        $this->expectException(BadCredentialsException::class);
        TokenClaims::user(array_replace($this->claims(),['active'=>false]),'https://auth.example/realms/bro-world','bro-world-api',100);
    }
}
