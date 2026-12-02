<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use App\Shipping\Application\LegacyShipmentBackfill;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:shipping:import-legacy-shipments')]
final class ImportLegacyShipmentsCommand extends Command
{
    public function __construct(private readonly LegacyShipmentBackfill $backfill)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Validate rows and count existing shipments.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $counts = ['eligible'=>0, 'existing'=>0, 'imported'=>0, 'invalid'=>0, 'conflict'=>0];
        $line = 0;
        while (($json = fgets(STDIN)) !== false) {
            ++$line;
            try {
                $row = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
                if (!is_array($row)) throw new \InvalidArgumentException('Expected a shipment record.');
                $result = $this->backfill->import($row, (bool) $input->getOption('dry-run'));
                ++$counts[$result];
                if ($result === 'conflict') {
                    $output->writeln('Divergent shipment: '.$row['order_id'], OutputInterface::OUTPUT_RAW);
                }
            } catch (\InvalidArgumentException | \JsonException $error) {
                ++$counts['invalid'];
                $output->writeln('Invalid input row '.$line.': '.$error->getMessage(), OutputInterface::OUTPUT_RAW);
            }
        }
        $output->writeln(json_encode($counts, JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);

        return $counts['invalid'] === 0 && $counts['conflict'] === 0 && feof(STDIN) ? self::SUCCESS : self::FAILURE;
    }
}
