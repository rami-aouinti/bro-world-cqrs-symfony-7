<?php

declare(strict_types=1);

namespace UI\Cli\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:journey:inbox:status', description: 'Read aggregate purchase inbox diagnostics without customer identifiers')]
final class JourneyInboxStatusCommand extends Command
{
    public function __construct(private readonly Connection $db)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $row = $this->db->fetchAssociative(
            'SELECT COUNT(*) AS total, MIN(received_at) AS first_received_at, MAX(received_at) AS last_received_at FROM marketing_journey_purchase_inbox'
        );
        $recent = $this->db->fetchOne(
            'SELECT COUNT(*) FROM marketing_journey_purchase_inbox WHERE received_at >= UTC_TIMESTAMP(6) - INTERVAL 24 HOUR'
        );

        $output->writeln(json_encode([
            'received_total' => (int) ($row['total'] ?? 0),
            'received_last_24h' => (int) $recent,
            'first_received_at_utc' => $row['first_received_at'] ?? null,
            'last_received_at_utc' => $row['last_received_at'] ?? null,
            'automatic_dispatch' => false,
        ], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
