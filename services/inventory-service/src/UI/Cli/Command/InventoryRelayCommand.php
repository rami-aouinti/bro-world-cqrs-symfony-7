<?php

declare(strict_types=1);

namespace UI\Cli\Command;

use App\Inventory\Infrastructure\InventoryRelay;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\SignalableCommandInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:inventory:outbox')]
final class InventoryRelayCommand extends Command implements SignalableCommandInterface
{
    private bool $stopping = false;

    public function __construct(private readonly InventoryRelay $relay)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('watch', null, InputOption::VALUE_NONE, 'Publish continuously in a bounded persistent process');
        $this->addOption('max-cycles', null, InputOption::VALUE_REQUIRED, 'Stop after this many batches (watch mode only)');
    }

    public function getSubscribedSignals(): array
    {
        return [SIGTERM, SIGINT];
    }

    public function handleSignal(int $signal, int|false $previousExitCode = 0): int|false
    {
        $this->stopping = true;
        return false;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->stopping = false;
        $watch = (bool) $input->getOption('watch');
        if ($watch && !extension_loaded('pcntl')) {
            $output->writeln('<error>Persistent mode requires PCNTL.</error>');
            return self::FAILURE;
        }
        $limit = $input->getOption('max-cycles');
        if ($limit !== null) {
            $limit = filter_var($limit, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($limit === false || !$watch) {
                $output->writeln('<error>--max-cycles requires --watch and a positive integer.</error>');
                return self::INVALID;
            }
        }
        $cycles = 0;
        $deadline = hrtime(true) + 3600 * 1_000_000_000;
        $delay = 2;

        do {
            $count = 0;
            while (!$this->stopping && $count < 100 && $this->relay->publishOne()) {
                ++$count;
            }
            if (!$watch || $count > 0) {
                $output->writeln('Published: '.$count);
            }
            ++$cycles;
            if (!$watch || ($limit !== null && $cycles >= $limit) || $this->stopping || hrtime(true) >= $deadline || memory_get_usage(true) >= 96 * 1024 * 1024) {
                break;
            }
            $seconds = $count > 0 ? 2 : $delay;
            $delay = $count > 0 ? 2 : min(30, $delay * 2);
            $until = hrtime(true) + ($seconds + random_int(0, 3)) * 1_000_000_000;
            while (!$this->stopping && hrtime(true) < $until) {
                usleep(100_000);
            }
        } while (!$this->stopping && hrtime(true) < $deadline);

        return self::SUCCESS;
    }
}
