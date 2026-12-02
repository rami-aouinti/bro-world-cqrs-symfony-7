<?php

declare(strict_types=1);

namespace UI\Cli\Command;

use App\Reporting\Application\Payments\GetPaymentSummary;
use App\Shared\Application\Query\QueryBusInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:reporting:payment-summary', description: 'Export daily payment projections for reconciliation')]
final class PaymentReportingSummaryCommand extends Command
{
    public function __construct(private readonly QueryBusInterface $queries)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('from', InputArgument::REQUIRED, 'Inclusive UTC date (YYYY-MM-DD)')
            ->addArgument('to', InputArgument::REQUIRED, 'Exclusive UTC date (YYYY-MM-DD)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $query = new GetPaymentSummary($input->getArgument('from'), $input->getArgument('to'));
        } catch (\InvalidArgumentException $exception) {
            $output->writeln($exception->getMessage());

            return self::INVALID;
        }

        $summary = $this->queries->ask($query);
        $output->writeln(json_encode($summary->days, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }
}
