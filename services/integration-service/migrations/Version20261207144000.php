<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207144000 extends AbstractMigration
{
    public function getDescription(): string { return 'Tenant scoped synchronization schedules'; }
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE saas_sync_schedules (organization_id CHAR(36) NOT NULL, draft_id CHAR(36) NOT NULL, actor_issuer VARCHAR(255) NOT NULL, actor_subject VARCHAR(255) NOT NULL, credential_version INT UNSIGNED NOT NULL, interval_minutes INT UNSIGNED NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 0, next_run_at DATETIME NOT NULL, last_run_at DATETIME DEFAULT NULL, last_job_id CHAR(36) DEFAULT NULL, last_error VARCHAR(40) DEFAULT NULL, PRIMARY KEY(organization_id,draft_id), INDEX idx_saas_schedule_due (enabled,next_run_at), CONSTRAINT fk_saas_schedule_draft FOREIGN KEY (organization_id,draft_id) REFERENCES saas_connector_drafts(organization_id,id) ON DELETE RESTRICT, CONSTRAINT fk_saas_schedule_job FOREIGN KEY (organization_id,draft_id,last_job_id) REFERENCES saas_sync_jobs(organization_id,draft_id,id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Schedule history must be retained.'); }
    public function isTransactional(): bool { return false; }
}
