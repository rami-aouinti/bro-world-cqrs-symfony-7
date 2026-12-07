<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

enum TenantRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';
    case Viewer = 'viewer';

    public function canManageConnections(): bool
    {
        return $this === self::Owner || $this === self::Admin;
    }
}
