<?php

declare(strict_types=1);

namespace App\Reporting\Application\Payments;

use App\Shared\Application\Query\QueryInterface;
use App\Shared\Application\UtcDateRange;

final readonly class GetPaymentSummary implements QueryInterface
{
    public function __construct(public string $from, public string $to)
    {
        new UtcDateRange($from, $to);
    }
}
