<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Catalog\Infrastructure\Reliability\{CatalogOutbox, CatalogOutboxRelay};
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name: 'app:catalog:outbox', description: 'Publish durable catalog outbox entries')]
final class CatalogOutboxCommand extends Command
{
    public function __construct(private readonly CatalogOutboxRelay $relay, private readonly CatalogOutbox $outbox) { parent::__construct(); }
    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum messages per run', '100')
            ->addOption('status', null, InputOption::VALUE_NONE, 'Only count pending messages');
    }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->getOption('status')) { $output->writeln('Pending: ' . $this->outbox->pending()); return self::SUCCESS; }
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
        if ($limit === false) { return self::INVALID; }
        $count = 0;
        while ($count < $limit && $this->relay->publishOne()) { ++$count; }
        $output->writeln('Published: ' . $count);
        return self::SUCCESS;
    }
}
