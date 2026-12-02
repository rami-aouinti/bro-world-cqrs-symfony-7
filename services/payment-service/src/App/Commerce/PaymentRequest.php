<?php
declare(strict_types=1);

namespace App\Commerce;

use Ramsey\Uuid\Uuid;

final readonly class PaymentRequest
{
    private function __construct(
        public string $orderId,
        public string $ownerHash,
        public int $cents,
        public string $currency,
        public string $choice,
        public string $provider,
    ) {}

    public static function fromArray(string $id, array $data): self
    {
        if (!Uuid::isValid($id)
            || !is_int($data['cents'] ?? null) || $data['cents'] < 1
            || !in_array($data['currency'] ?? null, ['USD', 'EUR', 'GBP'], true)
            || !is_string($data['owner_hash'] ?? null)
            || !preg_match('/^[a-f0-9]{64}$/D', $data['owner_hash'])
            || !in_array($data['choice'] ?? null, ['approve', 'decline'], true)
            || ($data['provider'] ?? 'fake') !== 'fake') {
            throw new \InvalidArgumentException('Invalid payment');
        }
        return new self(strtolower($id), $data['owner_hash'], $data['cents'], $data['currency'], $data['choice'], 'fake');
    }

    public function status(): string
    {
        return $this->choice === 'approve' ? 'authorized' : 'declined';
    }

    public function matches(array $row): bool
    {
        return (int) $row['cents'] === $this->cents
            && $row['currency'] === $this->currency
            && hash_equals($row['owner_hash'], $this->ownerHash)
            && $row['status'] === $this->status();
    }
}
