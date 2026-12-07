<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

interface VerifiedIdentityDirectory
{
    public function resolve(string $email): VerifiedDirectoryIdentity;
}
