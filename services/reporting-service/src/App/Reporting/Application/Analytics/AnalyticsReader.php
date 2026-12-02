<?php

declare(strict_types=1);

namespace App\Reporting\Application\Analytics;

interface AnalyticsReader
{
    public function read(GetAnalytics $query): array;
}
