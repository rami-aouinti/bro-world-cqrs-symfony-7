<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use App\Commerce\Shipping\Application\ShipmentOutboxRelay;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:shipment:outbox')]
final class ShipmentOutboxCommand extends Command
{
    public function __construct(private readonly ShipmentOutboxRelay $relay)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('status', null, InputOption::VALUE_NONE)
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Batch size', '100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->getOption('status')) {
            $output->writeln('Pending: ' . $this->relay->pending());

            return self::SUCCESS;
        }

        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 1000],
        ]);
        if ($limit === false) {
            return self::INVALID;
        }

        $published = 0;
        while ($published < $limit && $this->relay->publishOne()) {
            ++$published;
        }

        $output->writeln('Published: ' . $published);

        return self::SUCCESS;
    }
}
