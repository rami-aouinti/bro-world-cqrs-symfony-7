<?php

declare(strict_types=1);

namespace UI\Cli\Command;

use App\Payment\Application\PaymentReportingReplay;
use App\Payment\Application\PaymentReportingSummary;
use App\Shared\Application\UtcDateRange;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:payment:reporting', description: 'Export payment history totals or replay a batch to Reporting')]
final class PaymentReportingCommand extends Command
{
    public function __construct(
        private readonly PaymentReportingSummary $summary,
        private readonly PaymentReportingReplay $replay,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('from', InputArgument::REQUIRED, 'Inclusive UTC date (YYYY-MM-DD)')
            ->addArgument('to', InputArgument::REQUIRED, 'Exclusive UTC date (YYYY-MM-DD)')
            ->addOption('replay', null, InputOption::VALUE_NONE, 'Publish a batch to the Reporting queue')
            ->addOption('after', null, InputOption::VALUE_REQUIRED, 'Replay cursor returned by the previous batch')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Replay batch size (1–1000)', '100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $range = new UtcDateRange($input->getArgument('from'), $input->getArgument('to'));
            $after = $input->getOption('after');
            $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 1000],
            ]);
            if (($after !== null && !Uuid::isValid($after)) || $limit === false) {
                throw new \InvalidArgumentException('Use a valid UUID cursor and a batch size between 1 and 1000.');
            }
        } catch (\InvalidArgumentException $exception) {
            $output->writeln($exception->getMessage());

            return self::INVALID;
        }

        $result = $input->getOption('replay')
            ? $this->replay->replay($range, $after ?? '', $limit)
            : $this->summary->read($range);
        $output->writeln(json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }
}
