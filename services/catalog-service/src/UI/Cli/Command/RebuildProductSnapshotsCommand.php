<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use App\Catalog\Infrastructure\Repository\ProductSnapshotAuditor;
use App\Catalog\Infrastructure\Repository\ProductSnapshotStore;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:snapshot:rebuild', description: 'Plan or repair product snapshots using authoritative event history')]
final class RebuildProductSnapshotsCommand extends Command
{
    public function __construct(
        private readonly Connection $db,
        private readonly ProductSnapshotAuditor $auditor,
        private readonly ProductSnapshotStore $snapshots,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('product', null, InputOption::VALUE_REQUIRED, 'Target one product UUID')
            ->addOption('after', null, InputOption::VALUE_REQUIRED, 'Resume after this product UUID')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum products in one batch', '100')
            ->addOption('include-behind', null, InputOption::VALUE_NONE, 'Refresh valid but older snapshots')
            ->addOption('apply', null, InputOption::VALUE_NONE, 'Apply repairs; otherwise read-only dry-run');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        $product = $input->getOption('product');
        $after = $input->getOption('after');
        $apply = (bool) $input->getOption('apply');
        if ($limit === false || ($product !== null && !Uuid::isValid($product))
            || ($after !== null && !Uuid::isValid($after)) || ($product !== null && $after !== null)) {
            $output->writeln('<error>Invalid limit or product cursor.</error>');
            return self::INVALID;
        }

        $ids = $product !== null ? [Uuid::fromString($product)->toString()] : $this->db->fetchFirstColumn(
            'SELECT id FROM catalog_products'.($after !== null ? ' WHERE id > ?' : '').' ORDER BY id LIMIT '.$limit,
            $after !== null ? [Uuid::fromString($after)->toString()] : []
        );
        $counts = ['unchanged' => 0, 'planned' => 0, 'repaired' => 0, 'conflict' => 0, 'error' => 0];
        $last = null;
        foreach ($ids as $id) {
            $last = $id;
            try {
                $observed = $this->snapshots->repairCandidate($id);
                $result = $this->auditor->inspect($id);
                $status = $result['status'];
                $eligible = in_array($status, ['missing', 'invalid', 'inconsistent'], true)
                    || ($status === 'behind' && $input->getOption('include-behind'));
                if (!$eligible) {
                    $outcome = 'unchanged';
                } elseif ($observed !== $this->snapshots->repairCandidate($id)
                    || ($observed !== null && $observed['playhead'] > $result['event_playhead'])) {
                    $outcome = 'conflict';
                } elseif (!$apply) {
                    $outcome = 'planned';
                } else {
                    $outcome = $this->snapshots->repair($result['product'], $observed) ? 'repaired' : 'conflict';
                }
                ++$counts[$outcome];
                $output->writeln(sprintf('%s %s %s', $id, $status, $outcome));
                unset($result);
            } catch (\Exception $error) {
                ++$counts['error'];
                $output->writeln(sprintf('%s error=%s', $id, $error::class));
            }
            if (memory_get_usage(true) >= 96 * 1024 * 1024) {
                break;
            }
        }
        $output->writeln(json_encode(['counts' => $counts, 'last_processed' => $last, 'read_only' => !$apply], JSON_THROW_ON_ERROR));

        return $counts['conflict'] + $counts['error'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
