<?php

declare(strict_types=1);

namespace Tests\App\Marketing\Domain;

use App\Marketing\Domain\NewsletterRetryPolicy;
use PHPUnit\Framework\TestCase;

final class NewsletterRetryPolicyTest extends TestCase
{
    public function testBackoffAndMaximum(): void
    {
        foreach ([0 => 30, 1 => 30, 2 => 60, 3 => 120, 7 => 1920, 8 => 3600, 100 => 3600] as $attempt => $delay) {
            self::assertSame($delay, NewsletterRetryPolicy::delay($attempt));
        }
    }
}
