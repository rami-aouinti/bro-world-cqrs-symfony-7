<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\TenantContext;
use App\Integration\Application\Saas\TenantRole;
use PHPUnit\Framework\TestCase;

final class SaasTenantRoleTest extends TestCase
{
    public function testOnlyOwnersAndAdminsCanManageConnections(): void
    {
        self::assertTrue(TenantRole::Owner->canManageConnections());
        self::assertTrue(TenantRole::Admin->canManageConnections());
        self::assertFalse(TenantRole::Member->canManageConnections());
        self::assertFalse(TenantRole::Viewer->canManageConnections());
    }

    public function testInvalidIdentityIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TenantContext::validateIdentity('https://auth.example.test/realms/bro', '');
    }

    public function testInvalidOrganizationIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TenantContext('invalid', 'https://auth.example.test/realms/bro', 'subject', TenantRole::Owner);
    }

    public function testValidIdentityIsPreserved(): void
    {
        $context = new TenantContext('f8ad5eba-96bf-4f89-9d65-fb48b2f457ad', 'https://auth.example.test/realms/bro', 'Subject-1', TenantRole::Viewer);
        self::assertSame('Subject-1', $context->subject);
        self::assertSame(TenantRole::Viewer, $context->role);
    }
}
