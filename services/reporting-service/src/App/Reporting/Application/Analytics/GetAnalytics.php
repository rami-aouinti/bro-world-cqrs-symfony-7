<?php

declare(strict_types=1);

namespace App\Reporting\Application\Analytics;

use App\Shared\Application\Query\QueryInterface;
use App\Shared\Application\UtcDateRange;

final readonly class GetAnalytics implements QueryInterface
{
    public function __construct(
        public UtcDateRange $range,
        public string $group = 'day',
        public ?string $currency = null,
        public ?UtcDateRange $comparison = null,
    ) {
        if (!in_array($group, ['day', 'month', 'year'], true)
            || ($currency !== null && preg_match('/^[A-Z]{3}$/D', $currency) !== 1)) {
            throw new \InvalidArgumentException('Invalid grouping or currency.');
        }
    }

    public static function fromParameters(array $parameters): self
    {
        $from = $parameters['from'] ?? null;
        $to = $parameters['to'] ?? null;
        $group = $parameters['group'] ?? 'day';
        $currency = $parameters['currency'] ?? null;
        $compareFrom = $parameters['compareFrom'] ?? null;
        $compareTo = $parameters['compareTo'] ?? null;

        if (!is_string($from) || !is_string($to) || !is_string($group) || ($currency !== null && !is_string($currency))
            || (($compareFrom !== null || $compareTo !== null) && (!is_string($compareFrom) || !is_string($compareTo)))) {
            throw new \InvalidArgumentException('Use scalar filters and provide both dates for each period.');
        }

        return new self(
            new UtcDateRange($from, $to),
            $group,
            $currency,
            $compareFrom !== null ? new UtcDateRange($compareFrom, $compareTo) : null,
        );
    }
}
