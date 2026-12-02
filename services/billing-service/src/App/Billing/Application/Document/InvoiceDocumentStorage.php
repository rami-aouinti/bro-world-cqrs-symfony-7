<?php

declare(strict_types=1);

namespace App\Billing\Application\Document;

interface InvoiceDocumentStorage
{
    public function read(string $id): ?string;

    public function create(string $id, string $pdf): void;
}
