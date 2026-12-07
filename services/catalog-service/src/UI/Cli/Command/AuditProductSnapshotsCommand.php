<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use App\Catalog\Infrastructure\Repository\ProductSnapshotAuditor;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:snapshot:audit', description: 'Compare product snapshots against authoritative event history')]
final class AuditProductSnapshotsCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly ProductSnapshotAuditor $auditor)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('product', null, InputOption::VALUE_REQUIRED, 'Audit one product UUID')
            ->addOption('after', null, InputOption::VALUE_REQUIRED, 'Resume after this product UUID')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum products in one batch', '100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        $product = $input->getOption('product');
        $after = $input->getOption('after');
        if ($limit === false || ($product !== null && !Uuid::isValid($product))
            || ($after !== null && !Uuid::isValid($after)) || ($product !== null && $after !== null)) {
            $output->writeln('<error>Invalid limit or product cursor.</error>');
            return self::INVALID;
        }

        $ids = $product !== null ? [Uuid::fromString($product)->toString()] : $this->db->fetchFirstColumn(
            'SELECT id FROM catalog_products'.($after !== null ? ' WHERE id > ?' : '').' ORDER BY id LIMIT '.$limit,
            $after !== null ? [Uuid::fromString($after)->toString()] : []
        );
        $counts = ['valid' => 0, 'behind' => 0, 'missing' => 0, 'invalid' => 0, 'inconsistent' => 0, 'error' => 0];
        $last = null;
        foreach ($ids as $id) {
            $last = $id;
            try {
                $result = $this->auditor->inspect($id);
                ++$counts[$result['status']];
                $output->writeln(sprintf('%s %s snapshot=%s event=%d', $id, $result['status'], $result['snapshot_playhead'] ?? '-', $result['event_playhead']));
            } catch (\Exception $error) {
                ++$counts['error'];
                $output->writeln(sprintf('%s error=%s', $id, $error::class));
            }
            if (memory_get_usage(true) >= 96 * 1024 * 1024) {
                break;
            }
        }
        $output->writeln(json_encode(['counts' => $counts, 'last_processed' => $last, 'read_only' => true], JSON_THROW_ON_ERROR));

        return $counts['invalid'] + $counts['inconsistent'] + $counts['error'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
