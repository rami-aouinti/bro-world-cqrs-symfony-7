<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207148000 extends AbstractMigration
{
    public function getDescription(): string { return 'Tenant sync manual retry lineage and management audit'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_sync_jobs ADD retry_of_job_id CHAR(36) DEFAULT NULL, ADD CONSTRAINT fk_saas_sync_retry_parent FOREIGN KEY (organization_id,draft_id,retry_of_job_id) REFERENCES saas_sync_jobs(organization_id,draft_id,id) ON DELETE RESTRICT');
        $this->addSql('CREATE TABLE saas_sync_job_audit (id CHAR(36) NOT NULL, organization_id CHAR(36) NOT NULL, draft_id CHAR(36) NOT NULL, job_id CHAR(36) NOT NULL, actor_issuer VARCHAR(255) NOT NULL, actor_subject VARCHAR(255) NOT NULL, action VARCHAR(24) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(id), INDEX idx_saas_job_audit_scope (organization_id,draft_id,job_id,created_at), CONSTRAINT fk_saas_job_audit_job FOREIGN KEY (organization_id,draft_id,job_id) REFERENCES saas_sync_jobs(organization_id,draft_id,id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Job management history must be retained.'); }
    public function isTransactional(): bool { return false; }
}
