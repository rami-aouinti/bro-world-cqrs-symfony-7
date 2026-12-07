<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207141000 extends AbstractMigration
{
    public function getDescription(): string { return 'Use synchronization jobs as transactional dispatch outbox'; }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_sync_jobs ADD dispatched_at DATETIME DEFAULT NULL, ADD INDEX idx_saas_sync_dispatch (status,dispatched_at,created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Dispatch history must be retained.');
    }

    public function isTransactional(): bool { return false; }
}
