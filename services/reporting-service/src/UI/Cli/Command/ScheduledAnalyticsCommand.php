<?php

declare(strict_types=1);

namespace UI\Cli\Command;

use App\Reporting\Application\Analytics\GetAnalytics;
use App\Reporting\Infrastructure\Analytics\AnalyticsExport;
use App\Reporting\Infrastructure\Analytics\ScheduledReportNotification;
use App\Shared\Application\Query\QueryBusInterface;
use App\Shared\Application\UtcDateRange;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:reporting:scheduled-export', description: 'Archive an export for the last closed UTC period')]
final class ScheduledAnalyticsCommand extends Command
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly AnalyticsExport $exports,
        private readonly string $directory,
        private readonly ScheduledReportNotification $notifications,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('period', InputArgument::REQUIRED, 'day, month or year')
            ->addArgument('format', InputArgument::REQUIRED, 'csv, xlsx or pdf')
            ->addOption('currency', null, InputOption::VALUE_REQUIRED, 'Filter by ISO currency');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $period = $input->getArgument('period');
        $format = $input->getArgument('format');
        if (!in_array($period, ['day', 'month', 'year'], true) || !in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            return self::INVALID;
        }

        $now = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
        $end = match ($period) {
            'day' => $now,
            'month' => $now->modify('first day of this month'),
            'year' => $now->setDate((int) $now->format('Y'), 1, 1),
        };
        $range = new UtcDateRange($end->modify('-1 '.$period)->format('Y-m-d'), $end->format('Y-m-d'));
        try {
            $query = new GetAnalytics($range, $period, $input->getOption('currency'));
        } catch (\InvalidArgumentException $exception) {
            $output->writeln($exception->getMessage());

            return self::INVALID;
        }

        $filename = implode('-', [$period, $range->from, $query->currency ?? 'all']).'.'.$format;
        $output->writeln($this->archive($query, $format, $filename));

        return self::SUCCESS;
    }

    private function archive(GetAnalytics $query, string $format, string $filename): string
    {
        $path = rtrim($this->directory, '/').'/'.$filename;
        $lock = fopen(rtrim($this->directory, '/').'/.scheduler.lock', 'c');
        if ($lock === false) {
            throw new \RuntimeException('Could not open report archive lock.');
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new \RuntimeException('Could not lock report archive.');
            }
            if (is_file($path)) {
                $this->notifications->send($path);

                return $path;
            }

            [, $data] = $this->exports->render($this->queries->ask($query), $format);
            $temp = tempnam($this->directory, '.report-');
            if ($temp === false) {
                throw new \RuntimeException('Could not allocate report archive file.');
            }
            try {
                if (file_put_contents($temp, $data) !== strlen($data) || !rename($temp, $path)) {
                    throw new \RuntimeException('Could not archive report.');
                }
            } finally {
                if (is_file($temp)) {
                    unlink($temp);
                }
            }

            $this->notifications->send($path);

            return $path;
        } finally {
            fclose($lock);
        }
    }
}
