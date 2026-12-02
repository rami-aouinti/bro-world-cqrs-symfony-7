<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

interface ReturnReadRepository
{
    /** @return array<string, mixed>|null */
    public function find(GetReturn $query): ?array;

    /** @return array<string, mixed>|null */
    public function findForAdmin(GetAdminReturn $query): ?array;

    /** @return list<array<string, mixed>> */
    public function listForAdmin(ListReturns $query): array;

    /** @return list<array<string, mixed>> */
    public function listForOrder(ListOrderReturns $query): array;
}
