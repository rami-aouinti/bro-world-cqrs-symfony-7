<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207150000 extends AbstractMigration
{
    public function getDescription(): string { return 'Tenant product change history'; }
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE saas_sync_product_changes (organization_id CHAR(36) NOT NULL, draft_id CHAR(36) NOT NULL, job_id CHAR(36) NOT NULL, credential_version INT UNSIGNED NOT NULL, external_id VARBINARY(191) NOT NULL, change_type VARCHAR(16) NOT NULL, before_payload JSON DEFAULT NULL, after_payload JSON NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(organization_id,draft_id,job_id,external_id), INDEX idx_saas_change_product (organization_id,draft_id,credential_version,external_id,created_at), CONSTRAINT fk_saas_change_job FOREIGN KEY (organization_id,draft_id,job_id) REFERENCES saas_sync_jobs(organization_id,draft_id,id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Product change history must be retained.'); }
    public function isTransactional(): bool { return false; }
}
