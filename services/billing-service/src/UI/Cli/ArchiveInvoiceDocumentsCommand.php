<?php

declare(strict_types=1);

namespace UI\Cli;

use App\Billing\Application\Document\ArchiveInvoiceDocuments;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:billing:archive-invoices')]
final class ArchiveInvoiceDocumentsCommand extends Command
{
    public function __construct(private readonly ArchiveInvoiceDocuments $archiver)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->archiver->runBatch();

        return Command::SUCCESS;
    }
}
