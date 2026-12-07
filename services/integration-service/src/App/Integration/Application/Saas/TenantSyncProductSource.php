<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

interface TenantSyncProductSource
{
    /** @return iterable<list<array{external_id:string,payload:array}>> */
    public function batches(TenantSyncMessage $message, string $token): iterable;
}
