<?php
declare(strict_types=1);

namespace Tests;

use App\Catalog\Application\Worker\PersistentBatchRunner;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class PersistentBatchRunnerTest extends TestCase
{
    private function runner(Connection $db): PersistentBatchRunner
    {
        if (!function_exists('pcntl_signal') || !function_exists('posix_kill')) {
            self::markTestSkipped('Process signals unavailable');
        }
        return new PersistentBatchRunner($db, new NullLogger());
    }

    public function testInvalidBoundsAreRejected(): void
    {
        $runner = new PersistentBatchRunner($this->createMock(Connection::class), new NullLogger());
        $this->expectException(\InvalidArgumentException::class);
        $runner->run(static fn (): bool => false, 0);
    }

    public function testIdleBatchClosesConnectionAndExitsAtDeadline(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('close');
        $db->method('isTransactionActive')->willReturn(false);
        $calls = 0;
        $this->runner($db)->run(static function () use (&$calls): bool {
            ++$calls;
            return false;
        }, 5, 1);
        self::assertSame(1, $calls);
    }

    public function testUnexpectedFailureClosesConnectionAndPropagates(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('close');
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('test failure');
        $this->runner($db)->run(static function (): bool {
            throw new \RuntimeException('test failure');
        }, 3, 1);
    }

    public function testTerminationFinishesCurrentJobWithoutStartingAnother(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('close');
        $db->method('isTransactionActive')->willReturn(false);
        $previous = pcntl_signal_get_handler(SIGTERM);
        $calls = 0;
        $this->runner($db)->run(static function () use (&$calls): bool {
            ++$calls;
            posix_kill(getmypid(), SIGTERM);
            return true;
        }, 5, 5);
        self::assertSame(1, $calls);
        self::assertSame($previous, pcntl_signal_get_handler(SIGTERM));
    }

    public function testLeakedTransactionStopsWorker(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('close');
        $db->method('isTransactionActive')->willReturn(true);
        $this->expectException(\LogicException::class);
        $this->runner($db)->run(static fn (): bool => false, 5, 1);
    }
}
