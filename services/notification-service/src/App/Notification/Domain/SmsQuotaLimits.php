<?php
declare(strict_types=1);

namespace App\Notification\Domain;

final readonly class SmsQuotaLimits
{
    public function __construct(
        public int $dailyCount,
        public int $monthlyCount,
        public int $dailyMicros,
        public int $monthlyMicros,
    ) {
        if (min($dailyCount, $monthlyCount, $dailyMicros, $monthlyMicros) < 0) {
            throw new \InvalidArgumentException('SMS quota limits cannot be negative');
        }
    }

    public function permits(int $count, int $spent, int $cost, bool $monthly): bool
    {
        $countLimit = $monthly ? $this->monthlyCount : $this->dailyCount;
        $spendLimit = $monthly ? $this->monthlyMicros : $this->dailyMicros;

        return min($count, $spent) >= 0 && $cost > 0
            && $count < $countLimit && $spent <= $spendLimit
            && $cost <= $spendLimit - $spent;
    }
}
