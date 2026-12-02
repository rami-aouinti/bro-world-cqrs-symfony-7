<?php

declare(strict_types=1);

namespace App\Returns\Domain;

use Ramsey\Uuid\Uuid;

final class ReturnRequest
{
    private ReturnStatus $status = ReturnStatus::Requested;
    private ?ReturnDecision $decision = null;

    /** @param non-empty-list<ReturnLine> $lines */
    private function __construct(
        public readonly string $id,
        public readonly string $orderId,
        public readonly array $lines,
        public readonly string $reason,
        public readonly \DateTimeImmutable $requestedAt,
    ) {
    }

    /** @param list<ReturnLine> $lines */
    public static function request(
        string $id,
        string $orderId,
        array $lines,
        string $reason,
        \DateTimeImmutable $requestedAt,
    ): self {
        $reason = trim($reason);
        if (!Uuid::isValid($id) || !Uuid::isValid($orderId) || $lines === [] || $reason === '') {
            throw new \InvalidArgumentException('A return requires valid identifiers, at least one line and a reason.');
        }

        $seen = [];
        foreach ($lines as $line) {
            if (isset($seen[$line->orderLineId])) {
                throw new \InvalidArgumentException('An order line can appear only once per return.');
            }
            $seen[$line->orderLineId] = true;
        }

        return new self(strtolower($id), strtolower($orderId), array_values($lines), $reason, $requestedAt);
    }

    public function approve(string $actorId, \DateTimeImmutable $at): void
    {
        $this->recordDecision(new ReturnDecision(ReturnStatus::Approved, $actorId, $at));
    }

    public function reject(string $actorId, \DateTimeImmutable $at, string $reason): void
    {
        $this->recordDecision(new ReturnDecision(ReturnStatus::Rejected, $actorId, $at, $reason));
    }

    public function status(): ReturnStatus
    {
        return $this->status;
    }

    public function decision(): ?ReturnDecision
    {
        return $this->decision;
    }

    public function recordDecision(ReturnDecision $decision): void
    {
        if ($this->status !== ReturnStatus::Requested || $decision->at < $this->requestedAt) {
            throw new \DomainException('The return cannot be decided in its current state or before it was requested.');
        }

        $this->status = $decision->status;
        $this->decision = $decision;
    }
}
