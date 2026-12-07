<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\SmsAttemptStatus as Status;
use PHPUnit\Framework\TestCase;

final class SmsAttemptStatusTest extends TestCase
{
    public function testUnknownOutcomeCannotBeDispatchedAgain(): void
    {
        self::assertTrue(Status::Dispatching->canTransitionTo(Status::Unknown));
        self::assertFalse(Status::Unknown->canTransitionTo(Status::Dispatching));
        self::assertTrue(Status::Unknown->canTransitionTo(Status::Delivered));
    }

    public function testFinalStatesAreImmutable(): void
    {
        foreach ([Status::Delivered, Status::Undeliverable, Status::Rejected] as $status) {
            foreach (Status::cases() as $next) {
                self::assertFalse($status->canTransitionTo($next));
            }
        }
    }

    public function testAcceptedRequiresReference(): void
    {
        self::assertTrue(Status::Accepted->requiresReference());
        self::assertTrue(Status::Delivered->requiresReference());
        self::assertFalse(Status::Unknown->requiresReference());
    }
}
