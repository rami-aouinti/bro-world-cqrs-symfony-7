<?php
declare(strict_types=1);

namespace App\Catalog\Application\Worker;

use App\Catalog\Infrastructure\Monitoring\CatalogWorkerMetrics;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;

/** Runs independent durable jobs; job processors own their transactions and locks. */
final class PersistentBatchRunner
{
    private bool $stopping = false;

    public function __construct(private readonly Connection $db, private readonly LoggerInterface $logger, private readonly ?CatalogWorkerMetrics $metrics = null) {}

    /** @param callable(): bool $next */
    public function run(callable $next, int $batch, int $lifetime = 3600, string $worker = ''): void
    {
        if ($batch < 1 || $batch > 10 || $lifetime < 1 || $lifetime > 3600) {
            throw new \InvalidArgumentException('Invalid worker bounds');
        }
        if (!function_exists('pcntl_signal') || !function_exists('pcntl_async_signals')) {
            throw new \RuntimeException('Persistent workers require pcntl');
        }
        $this->stopping = false;
        $previousAsync = pcntl_async_signals(true);
        $previousTerm = pcntl_signal_get_handler(SIGTERM);
        $previousInt = pcntl_signal_get_handler(SIGINT);
        $stop = function (): void { $this->stopping = true; };
        pcntl_signal(SIGTERM, $stop);
        pcntl_signal(SIGINT, $stop);
        $deadline = hrtime(true) + $lifetime * 1_000_000_000;
        $delay = 2;
        try {
            while (!$this->stopping && hrtime(true) < $deadline && memory_get_usage(true) < 96 * 1024 * 1024) {
                $count = 0;
                $started = hrtime(true);
                try {
                    while ($count < $batch && !$this->stopping && hrtime(true) < $deadline && memory_get_usage(true) < 96 * 1024 * 1024) {
                        if (!$next()) {
                            break;
                        }
                        ++$count;
                    }
                    if ($this->db->isTransactionActive()) {
                        throw new \LogicException('Job left a transaction open');
                    }
                } catch (\Throwable $error) {
                    $this->metrics?->observe($worker, $count, (hrtime(true) - $started) / 1e9, 0, true);
                    $this->logger->error('Catalog persistent worker stopped after unexpected error', ['exception_class' => $error::class]);
                    throw $error;
                } finally {
                    // Release idle connections, named locks and stale DBAL session state.
                    $this->db->close();
                }
                if ($count > 0) {
                    $delay = 2;
                    $this->logger->info('Catalog worker batch processed', ['count' => $count]);
                }
                $seconds = min(30, $delay + random_int(0, 3));
                $this->metrics?->observe($worker, $count, (hrtime(true) - $started) / 1e9, $seconds);
                $until = min($deadline, hrtime(true) + $seconds * 1_000_000_000);
                while (!$this->stopping && hrtime(true) < $until) {
                    usleep(100_000);
                }
                if ($count === 0) {
                    $delay = min(30, $delay * 2);
                }
            }
        } finally {
            pcntl_signal(SIGTERM, $previousTerm);
            pcntl_signal(SIGINT, $previousInt);
            pcntl_async_signals($previousAsync);
        }
    }
}
