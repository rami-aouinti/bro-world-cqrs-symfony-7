<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use App\Catalog\Infrastructure\Repository\ProductStore;
use App\Catalog\Infrastructure\Repository\ProductSnapshotStore;
use Broadway\EventStore\EventStore;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:snapshot:benchmark', description: 'Compare full and snapshot-assisted product replay without writing data')]
final class BenchmarkProductReplayCommand extends Command
{
    public function __construct(
        private readonly Connection $db,
        private readonly ProductStore $products,
        private readonly ProductSnapshotStore $snapshots,
        private readonly EventStore $eventStore,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('product', null, InputOption::VALUE_REQUIRED, 'Target one product UUID')
            ->addOption('after', null, InputOption::VALUE_REQUIRED, 'Resume after this product UUID')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum products in one batch', '50');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 200]]);
        $product = $input->getOption('product');
        $after = $input->getOption('after');
        if ($limit === false || ($product !== null && !Uuid::isValid($product))
            || ($after !== null && !Uuid::isValid($after)) || ($product !== null && $after !== null)) {
            $output->writeln('<error>Invalid limit or product cursor.</error>');
            return self::INVALID;
        }

        $ids = $product !== null ? [Uuid::fromString($product)->toString()] : $this->db->fetchFirstColumn(
            'SELECT product_id FROM catalog_product_snapshots'.($after !== null ? ' WHERE product_id > ?' : '').' ORDER BY product_id LIMIT '.$limit,
            $after !== null ? [Uuid::fromString($after)->toString()] : []
        );
        $fullTimes = [];
        $snapshotTimes = [];
        $counts = ['compared' => 0, 'missing' => 0, 'version_changed' => 0, 'inconsistent' => 0, 'error' => 0];
        $last = null;
        foreach ($ids as $id) {
            $last = $id;
            try {
                // Alternate order to reduce systematic warm-cache bias.
                if (count($fullTimes) % 2 === 0) {
                    $start = hrtime(true);
                    $full = $this->products->loadFull($id);
                    $fullMs = (hrtime(true) - $start) / 1e6;
                    $start = hrtime(true);
                    $snapshot = $this->snapshots->find($id);
                    if ($snapshot !== null) {
                        $snapshot->initializeState($this->eventStore->loadFromPlayhead($id, $snapshot->getPlayhead() + 1));
                    }
                    $snapshotMs = (hrtime(true) - $start) / 1e6;
                } else {
                    $start = hrtime(true);
                    $snapshot = $this->snapshots->find($id);
                    if ($snapshot !== null) {
                        $snapshot->initializeState($this->eventStore->loadFromPlayhead($id, $snapshot->getPlayhead() + 1));
                    }
                    $snapshotMs = (hrtime(true) - $start) / 1e6;
                    $start = hrtime(true);
                    $full = $this->products->loadFull($id);
                    $fullMs = (hrtime(true) - $start) / 1e6;
                }

                if ($snapshot === null) {
                    ++$counts['missing'];
                } elseif ($full->getPlayhead() !== $snapshot->getPlayhead()) {
                    ++$counts['version_changed'];
                } elseif ($full->snapshotState() !== $snapshot->snapshotState()) {
                    ++$counts['inconsistent'];
                    $output->writeln($id.' inconsistent');
                } else {
                    ++$counts['compared'];
                    $fullTimes[] = $fullMs;
                    $snapshotTimes[] = $snapshotMs;
                }
                unset($full, $snapshot);
            } catch (\Exception $error) {
                ++$counts['error'];
                $output->writeln($id.' error='.$error::class);
            }
            if (memory_get_usage(true) >= 96 * 1024 * 1024) {
                break;
            }
        }

        $output->writeln(json_encode([
            'counts' => $counts,
            'full_ms' => $this->stats($fullTimes),
            'snapshot_ms' => $this->stats($snapshotTimes),
            'last_processed' => $last,
            'read_only' => true,
        ], JSON_THROW_ON_ERROR));

        return $counts['error'] + $counts['inconsistent'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** @param list<float> $times */
    private function stats(array $times): ?array
    {
        if ($times === []) {
            return null;
        }
        sort($times, SORT_NUMERIC);
        $count = count($times);

        return [
            'mean' => round(array_sum($times) / $count, 3),
            'p50' => round($times[(int) ceil($count * 0.5) - 1], 3),
            'p95' => round($times[(int) ceil($count * 0.95) - 1], 3),
            'max' => round($times[$count - 1], 3),
        ];
    }
}
