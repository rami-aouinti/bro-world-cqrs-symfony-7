<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Catalog\Infrastructure\Repository\ProductStore;
use App\Catalog\Infrastructure\Repository\ProductSnapshotStore;
use App\Catalog\Infrastructure\ReadModel\ProductReplayService;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputArgument, InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:es', description: 'Inspect, snapshot or rebuild catalog event streams')]
final class CatalogEventSourcingCommand extends Command
{
    public function __construct(private readonly ProductStore $products, private readonly ProductSnapshotStore $snapshots, private readonly ProductReplayService $replay) { parent::__construct(); }

    protected function configure(): void
    {
        $this->addArgument('action', InputArgument::REQUIRED, 'history | snapshot | verify | drop-snapshot | rebuild')
            ->addArgument('id', InputArgument::OPTIONAL, 'Product UUID; omit only for full rebuild')
            ->addOption('at', null, InputOption::VALUE_REQUIRED, 'Historical playhead (history only)')
            ->addOption('offline', null, InputOption::VALUE_NONE, 'Confirm all catalog writes and event workers are stopped');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $action = $input->getArgument('action');
        $id = $input->getArgument('id');
        if ($id !== null) { $id = Uuid::fromString($id)->toString(); }
        if ($action === 'rebuild') {
            if (!$input->getOption('offline')) {
                $output->writeln('<error>Stop API writes and event workers, then pass --offline.</error>');
                return self::INVALID;
            }
            $output->writeln('Products rebuilt: ' . $this->replay->rebuild($id));
            return self::SUCCESS;
        }
        if ($id === null) { return self::INVALID; }
        $result = match ($action) {
            'history' => $this->replay->history($id, $input->getOption('at') === null ? null : $this->version($input->getOption('at'))),
            'snapshot' => $this->snapshot($id),
            'verify' => $this->verify($id),
            'drop-snapshot' => $this->drop($id),
            default => null,
        };
        if ($result === null) { return self::INVALID; }
        $output->writeln(json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        return ($result['equal'] ?? true) ? self::SUCCESS : self::FAILURE;
    }

    private function version(string $value): int
    {
        if (!ctype_digit($value)) { throw new \InvalidArgumentException('Playhead must be non-negative.'); }
        return (int) $value;
    }

    private function snapshot(string $id): array
    {
        $product = $this->products->loadFull($id);
        $this->snapshots->save($product);
        return $product->snapshotState();
    }

    private function verify(string $id): array
    {
        $full = $this->products->loadFull($id)->snapshotState();
        $fast = $this->products->get($id)->snapshotState();
        return ['equal' => $full === $fast, 'full' => $full, 'optimized' => $fast];
    }

    private function drop(string $id): array
    {
        $this->snapshots->delete($id);
        return ['deleted' => $id];
    }
}
