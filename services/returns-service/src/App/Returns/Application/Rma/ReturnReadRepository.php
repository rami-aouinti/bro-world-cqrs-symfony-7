<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

interface ReturnReadRepository
{
    /** @return array<string, mixed>|null */
    public function find(GetReturn $query): ?array;
}
