<?php
declare(strict_types=1);
namespace App\Marketing\Domain;

final class CampaignMetrics
{
    public static function event(mixed $value):string
    {
        return match($value){'impression'=>'impressions','click'=>'clicks',default=>throw new \InvalidArgumentException('Invalid campaign event')};
    }
    public static function period(mixed $days):int
    {
        if (!is_string($days)&&!is_int($days)) throw new \InvalidArgumentException('Invalid period');
        if (!in_array((string)$days,['7','30','90'],true)) throw new \InvalidArgumentException('Invalid period');
        return (int)$days;
    }
}
