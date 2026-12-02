<?php

declare(strict_types=1);

namespace App\Reporting\Application\Payments;

use App\Shared\Application\Query\QueryInterface;

final readonly class GetPaymentSummary implements QueryInterface
{
    public function __construct(public string $from, public string $to)
    {
        $start = self::parseDate($from);
        $end = self::parseDate($to);

        if ($start >= $end || $start->diff($end)->days > 366) {
            throw new \InvalidArgumentException('Use an increasing date range of at most 366 days.');
        }
    }

    private static function parseDate(string $value): \DateTimeImmutable
    {
        if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value) !== 1 || $value < '1000-01-01') {
            throw new \InvalidArgumentException('Use dates in YYYY-MM-DD format.');
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new \InvalidArgumentException('Use dates in YYYY-MM-DD format.');
        }

        return $date;
    }
}
