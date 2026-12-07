<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use App\Integration\Application\ConnectionManager;

final readonly class TenantConnectionWriter
{
    public function __construct(private QuotaService $quotas, private ConnectionManager $connections) {}

    // Internal only. Must receive verified identity. Not safe to expose until
    // all asynchronous and platform-admin integration paths are reviewed.
    public function create(string $organizationId, string $issuer, string $subject, array $data): array
    {
        // ConnectionManager validates the endpoint and encrypts credentials.
        // Its insert and the ownership insert must share the same DBAL connection.
        return $this->quotas->withConnectionSlot(
            $organizationId,
            $issuer,
            $subject,
            fn (): array => $this->connections->create($data),
        );
    }
}
