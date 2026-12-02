<?php

declare(strict_types=1);

namespace App\Billing\Domain\Invoice;

use App\Shared\Contract\Billing\InvoiceSnapshotPayload;

final readonly class InvoiceSnapshot
{
    /** @param array<string, mixed> $data */
    private function __construct(public string $orderId, public string $ownerHash, public array $data)
    {
    }

    /** @param array<string, mixed> $input */
    public static function fromArray(string $orderId, array $input): self
    {
        $snapshot = InvoiceSnapshotPayload::fromArray($orderId, $input);

        return new self($snapshot->orderId, $snapshot->ownerHash, $snapshot->data);
    }

    public function fingerprint(): string
    {
        return hash('sha256', json_encode([$this->ownerHash, $this->data], JSON_THROW_ON_ERROR));
    }
}
