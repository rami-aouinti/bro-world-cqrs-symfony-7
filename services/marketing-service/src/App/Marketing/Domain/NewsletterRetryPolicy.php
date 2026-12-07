<?php

declare(strict_types=1);

namespace App\Marketing\Domain;

final class NewsletterRetryPolicy
{
    public static function delay(int $attempt): int
    {
        return min(3600, 30 * (2 ** max(0, min(7, $attempt - 1))));
    }
}
