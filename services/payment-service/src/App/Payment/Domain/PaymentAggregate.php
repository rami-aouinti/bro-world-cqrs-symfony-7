<?php
declare(strict_types=1);

namespace App\Payment\Domain;

final class PaymentAggregate
{
    private string $status = 'pending';
    private int $version = 0;
    private int $captured = 0;
    private int $refunded = 0;
    private array $pending = [];

    public function __construct(private readonly int $amount)
    {
        if ($amount < 1) throw new \InvalidArgumentException('Invalid amount');
    }

    public static function reconstitute(int $amount, array $events): self
    {
        $payment = new self($amount);
        foreach ($events as $event) $payment->apply($event);
        return $payment;
    }

    public function decide(bool $approve): void
    {
        $this->requireStatus('pending');
        $this->raise($approve ? 'authorized' : 'declined', 0);
    }

    public function capture(): void
    {
        $this->requireStatus('authorized');
        $this->raise('captured', $this->amount);
    }

    public function cancel(): void
    {
        $this->requireStatus('authorized');
        $this->raise('cancelled', 0);
    }

    public function refund(int $amount): void
    {
        $this->requireStatus('captured', 'partially_refunded');
        if ($amount < 1 || $amount > $this->captured - $this->refunded) {
            throw new \DomainException('Refund exceeds available balance');
        }
        $this->raise($this->refunded + $amount === $this->captured ? 'refunded' : 'partially_refunded', $amount);
    }

    public function status(): string { return $this->status; }
    public function version(): int { return $this->version; }
    public function captured(): int { return $this->captured; }
    public function refunded(): int { return $this->refunded; }
    public function events(): array { return $this->pending; }

    private function requireStatus(string ...$allowed): void
    {
        if (!in_array($this->status, $allowed, true)) throw new \DomainException('Invalid payment transition');
    }

    private function raise(string $type, int $amount): void
    {
        $event = ['type' => $type, 'amount' => $amount, 'version' => $this->version + 1];
        $this->apply($event);
        $this->pending[] = $event;
    }

    private function apply(array $event): void
    {
        if ($event['version'] !== $this->version + 1) throw new \UnexpectedValueException('Invalid event sequence');
        $type = $event['type'];
        $amount = $event['amount'];
        switch ($type) {
            case 'authorized':
            case 'declined':
                $this->requireStatus('pending');
                if ($amount !== 0) throw new \UnexpectedValueException('Invalid decision');
                break;
            case 'captured':
                $this->requireStatus('authorized');
                if ($amount !== $this->amount) throw new \UnexpectedValueException('Invalid capture');
                $this->captured = $amount;
                break;
            case 'cancelled':
                $this->requireStatus('authorized');
                if ($amount !== 0) throw new \UnexpectedValueException('Invalid cancellation');
                break;
            case 'partially_refunded':
            case 'refunded':
                $this->requireStatus('captured', 'partially_refunded');
                if ($amount < 1 || $amount > $this->captured - $this->refunded
                    || (($this->refunded + $amount === $this->captured) !== ($type === 'refunded'))) {
                    throw new \UnexpectedValueException('Invalid refund');
                }
                $this->refunded += $amount;
                break;
            default: throw new \UnexpectedValueException('Unknown payment event');
        }
        $this->status = $type;
        $this->version++;
    }
}
