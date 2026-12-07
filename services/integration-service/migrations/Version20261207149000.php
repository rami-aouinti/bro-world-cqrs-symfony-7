<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207149000 extends AbstractMigration
{
    public function getDescription(): string { return 'Indexes for bounded synchronization analytics and monitoring'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_sync_jobs ADD INDEX idx_saas_sync_finished (finished_at), ADD INDEX idx_saas_sync_scope_finished (organization_id,draft_id,finished_at), ADD INDEX idx_saas_sync_status_retry (status,retry_at)');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_sync_jobs DROP INDEX idx_saas_sync_finished, DROP INDEX idx_saas_sync_scope_finished, DROP INDEX idx_saas_sync_status_retry');
    }
    public function isTransactional(): bool { return false; }
}
