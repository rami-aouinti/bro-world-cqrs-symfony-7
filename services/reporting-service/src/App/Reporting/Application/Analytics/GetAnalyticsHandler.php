<?php

declare(strict_types=1);

namespace App\Reporting\Application\Analytics;

use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class GetAnalyticsHandler implements QueryHandlerInterface
{
    public function __construct(private AnalyticsReader $reader) {}

    public function __invoke(GetAnalytics $query): array
    {
        return $this->reader->read($query);
    }
}
