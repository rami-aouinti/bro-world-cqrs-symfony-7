<?php

declare(strict_types=1);

namespace App\Returns\Domain;

final readonly class ReturnDecision
{
    public string $actorId;
    public ?string $reason;

    public function __construct(
        public ReturnStatus $status,
        string $actorId,
        public \DateTimeImmutable $at,
        ?string $reason = null,
    ) {
        $this->actorId = trim($actorId);
        $this->reason = $reason === null ? null : trim($reason);
        if ($this->actorId === '' || !in_array($status, [ReturnStatus::Approved, ReturnStatus::Rejected], true)
            || ($status === ReturnStatus::Rejected && ($this->reason === null || $this->reason === ''))
        ) {
            throw new \InvalidArgumentException('A decision requires an actor and a final status, and a rejection requires a reason.');
        }
    }
}
