<?php

declare(strict_types=1);

namespace App\Billing\Application\Invoice;

interface InvoiceReadRepository
{
    public function find(string $id, ?string $ownerHash): ?InvoiceView;

    /** @return list<InvoiceView> */
    public function listForAdmin(?string $beforeId, ?bool $ready, string $number): array;

    public function listForOwner(string $ownerHash, ?string $beforeId): array;
}
