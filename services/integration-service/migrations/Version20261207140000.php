<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207140000 extends AbstractMigration
{
    public function getDescription(): string { return 'Isolated tenant synchronization jobs and product staging'; }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_connector_drafts ADD UNIQUE INDEX uniq_saas_draft_org_id (organization_id,id)');
        $this->addSql("CREATE TABLE saas_sync_jobs (id CHAR(36) NOT NULL, organization_id CHAR(36) NOT NULL, draft_id CHAR(36) NOT NULL, credential_version INT UNSIGNED NOT NULL, actor_issuer VARCHAR(255) NOT NULL, actor_subject VARCHAR(255) NOT NULL, mode VARCHAR(16) NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'queued', created_at DATETIME NOT NULL, started_at DATETIME DEFAULT NULL, finished_at DATETIME DEFAULT NULL, processed_count INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY(id), UNIQUE INDEX uniq_saas_sync_scope (organization_id,draft_id,id), INDEX idx_saas_sync_status (organization_id,draft_id,status), CONSTRAINT fk_saas_sync_draft FOREIGN KEY (organization_id,draft_id) REFERENCES saas_connector_drafts(organization_id,id) ON DELETE RESTRICT) ENGINE=InnoDB");
        $this->addSql('CREATE TABLE saas_sync_staged_products (organization_id CHAR(36) NOT NULL, draft_id CHAR(36) NOT NULL, job_id CHAR(36) NOT NULL, external_id VARBINARY(191) NOT NULL, payload JSON NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(organization_id,draft_id,job_id,external_id), CONSTRAINT fk_saas_sync_stage_job FOREIGN KEY (organization_id,draft_id,job_id) REFERENCES saas_sync_jobs(organization_id,draft_id,id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Tenant synchronization history must be retained.');
    }

    public function isTransactional(): bool { return false; }
}
