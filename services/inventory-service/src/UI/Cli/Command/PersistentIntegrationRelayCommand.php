<?php

declare(strict_types=1);

namespace UI\Cli\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\SignalableCommandInterface;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:inventory:integration-relay', description: 'Run availability and adjustment result relays in a bounded persistent process')]
final class PersistentIntegrationRelayCommand extends Command implements SignalableCommandInterface
{
    private bool $stopping = false;

    public function __construct(
        private readonly AvailabilityRelayCommand $availability,
        private readonly StockAdjustmentResultsCommand $adjustments,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('max-cycles', null, InputOption::VALUE_REQUIRED, 'Stop after this many complete relay cycles');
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
        if (!extension_loaded('pcntl')) {
            $output->writeln('<error>Persistent mode requires PCNTL.</error>');
            return self::FAILURE;
        }
        $limit = $input->getOption('max-cycles');
        if ($limit !== null) {
            $limit = filter_var($limit, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($limit === false) {
                $output->writeln('<error>--max-cycles must be a positive integer.</error>');
                return self::INVALID;
            }
        }
        $cycles = 0;
        // Recycle periodically to bound retained SDK and database state.
        $deadline = hrtime(true) + 3600 * 1_000_000_000;
        $delay = 2;
        while (!$this->stopping && hrtime(true) < $deadline && memory_get_usage(true) < 96 * 1024 * 1024) {
            $published = 0;
            foreach ([$this->availability, $this->adjustments] as $command) {
                if ($this->stopping) {
                    break;
                }
                $buffer = new BufferedOutput();
                $batchInput = new ArrayInput([]);
                $batchInput->setInteractive(false);
                // Fail fast: the supervisor restarts with a fresh connection after failure.
                if (self::SUCCESS !== $command->run($batchInput, $buffer)) {
                    return self::FAILURE;
                }
                $summary = trim($buffer->fetch());
                if (preg_match('/^Published (?:events|adjustment results): (\d+)$/D', $summary, $matches) !== 1) {
                    $output->writeln($summary);
                    return self::FAILURE;
                }
                $count = (int) $matches[1];
                $published += $count;
                if ($count > 0) {
                    $output->writeln($summary);
                }
            }
            ++$cycles;
            if ($this->stopping || ($limit !== null && $cycles >= $limit)) {
                break;
            }
            $seconds = $published > 0 ? 2 : $delay;
            $delay = $published > 0 ? 2 : min(30, $delay * 2);
            $until = hrtime(true) + ($seconds + random_int(0, 3)) * 1_000_000_000;
            while (!$this->stopping && hrtime(true) < $until) {
                usleep(100_000);
            }
        }
        return self::SUCCESS;
    }
}
