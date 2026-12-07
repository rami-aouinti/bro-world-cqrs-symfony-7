<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Ramsey\Uuid\Uuid;

final readonly class TenantContext
{
    public function __construct(
        public string $organizationId,
        public string $issuer,
        public string $subject,
        public TenantRole $role,
    ) {
        if (!Uuid::isValid($organizationId)) {
            throw new \InvalidArgumentException('Invalid organization ID.');
        }
        self::validateIdentity($issuer, $subject);
    }

    public static function validateIdentity(string $issuer, string $subject): void
    {
        foreach ([$issuer, $subject] as $value) {
            if (!preg_match('/^[\x21-\x7e]{1,255}$/D', $value)) {
                throw new \InvalidArgumentException('Invalid identity.');
            }
        }
    }
}
