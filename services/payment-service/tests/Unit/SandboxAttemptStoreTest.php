<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Payment\Application\SandboxAttemptStore;
use PHPUnit\Framework\TestCase;
final class SandboxAttemptStoreTest extends TestCase
{
    public function testPendingCanReachTerminalStates(): void
    {
        foreach(['succeeded','declined','expired','pending'] as $status) self::assertTrue(SandboxAttemptStore::allows('pending',$status));
    }
    public function testTerminalStateCannotBeReversed(): void
    {
        foreach(['succeeded','declined','expired'] as $from) {
            self::assertTrue(SandboxAttemptStore::allows($from,$from));
            foreach(['created','pending','succeeded','declined','expired'] as $to) {
                if ($from!==$to) self::assertFalse(SandboxAttemptStore::allows($from,$to));
            }
        }
    }
}
