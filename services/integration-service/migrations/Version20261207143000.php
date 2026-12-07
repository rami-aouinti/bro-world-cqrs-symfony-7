<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207143000 extends AbstractMigration
{
    public function getDescription(): string { return 'Tenant product registry and reconciliation counters'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_sync_staged_products ADD fingerprint CHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE saas_sync_jobs ADD added_count INT UNSIGNED NOT NULL DEFAULT 0, ADD changed_count INT UNSIGNED NOT NULL DEFAULT 0, ADD unchanged_count INT UNSIGNED NOT NULL DEFAULT 0');
        $this->addSql('CREATE TABLE saas_sync_product_registry (organization_id CHAR(36) NOT NULL, draft_id CHAR(36) NOT NULL, credential_version INT UNSIGNED NOT NULL, external_id VARBINARY(191) NOT NULL, payload JSON NOT NULL, fingerprint CHAR(64) NOT NULL, last_job_id CHAR(36) NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(organization_id,draft_id,credential_version,external_id), CONSTRAINT fk_saas_registry_job FOREIGN KEY (organization_id,draft_id,last_job_id) REFERENCES saas_sync_jobs(organization_id,draft_id,id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Tenant product reconciliation history must be retained.'); }
    public function isTransactional(): bool { return false; }
}
