<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Ramsey\Uuid\Uuid;

final readonly class TenantSyncMessage
{
    public function __construct(
        public string $organizationId,
        public string $draftId,
        public string $jobId,
    ) {
        foreach ([$organizationId, $draftId, $jobId] as $id) {
            if (!Uuid::isValid($id)) {
                throw new \InvalidArgumentException('Invalid synchronization scope.');
            }
        }
    }
}
