<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final class TeamInvitationToken
{
    public static function issue(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function digest(string $token): string
    {
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) {
            throw new \InvalidArgumentException('Invalid invitation.');
        }
        return hash('sha256',$token);
    }

    public static function validateRole(TenantRole $role): void
    {
        if ($role===TenantRole::Owner) {
            throw new \InvalidArgumentException('Ownership cannot be granted by invitation.');
        }
    }
}
