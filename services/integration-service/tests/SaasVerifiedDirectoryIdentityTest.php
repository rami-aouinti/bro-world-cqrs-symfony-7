<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\VerifiedDirectoryIdentity;
use PHPUnit\Framework\TestCase;

final class SaasVerifiedDirectoryIdentityTest extends TestCase
{
    private const ISSUER='https://auth.example.test/realms/bro-world';
    private const ID='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';

    private function user(): array
    {
        return ['id'=>self::ID,'email'=>'recipient@example.test','emailVerified'=>true,'enabled'=>true];
    }

    public function testVerifiedExactMatchResolvesStableIdentity(): void
    {
        $identity=VerifiedDirectoryIdentity::fromUsers(self::ISSUER,'Recipient@example.test',[$this->user()]);
        self::assertSame(self::ISSUER,$identity->issuer);
        self::assertSame(self::ID,$identity->subject);
    }

    public function testUnverifiedEmailCannotBeInvited(): void
    {
        $this->expectException(\DomainException::class);
        VerifiedDirectoryIdentity::fromUsers(self::ISSUER,'recipient@example.test',[array_replace($this->user(),['emailVerified'=>false])]);
    }

    public function testDisabledIdentityCannotBeInvited(): void
    {
        $this->expectException(\DomainException::class);
        VerifiedDirectoryIdentity::fromUsers(self::ISSUER,'recipient@example.test',[array_replace($this->user(),['enabled'=>false])]);
    }

    public function testAmbiguousMatchesAreDenied(): void
    {
        $this->expectException(\DomainException::class);
        VerifiedDirectoryIdentity::fromUsers(self::ISSUER,'recipient@example.test',[$this->user(),$this->user()]);
    }

    public function testWrongEmailIsDenied(): void
    {
        $this->expectException(\DomainException::class);
        VerifiedDirectoryIdentity::fromUsers(self::ISSUER,'other@example.test',[$this->user()]);
    }

    public function testInvalidEmailIsDenied(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        VerifiedDirectoryIdentity::email("recipient@example.test\nBcc: other@example.test");
    }
}
