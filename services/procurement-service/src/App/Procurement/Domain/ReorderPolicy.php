<?php
declare(strict_types=1);
namespace App\Procurement\Domain;
final class ReorderPolicy
{
    public static function validate(int $threshold,int $target): void
    {
        if ($threshold<0||$target<=$threshold||$target>1000000000) throw new \InvalidArgumentException('Invalid reorder policy');
    }
    public static function suggested(int $available,int $threshold,int $target,bool $closed): int
    {
        self::validate($threshold,$target);
        return !$closed&&$available<=$threshold ? max(0,$target-$available) : 0;
    }
}
