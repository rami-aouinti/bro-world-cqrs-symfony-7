<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207130000 extends AbstractMigration
{
    public function getDescription(): string { return 'Add safe connector lifecycle state and audit history'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_connector_drafts ADD deleted_at DATETIME DEFAULT NULL, ADD updated_at DATETIME DEFAULT NULL, ADD credential_version INT UNSIGNED NOT NULL DEFAULT 1');
        $this->addSql('CREATE TABLE saas_connector_lifecycle_audit (id CHAR(36) NOT NULL PRIMARY KEY, organization_id CHAR(36) NOT NULL, draft_id CHAR(36) NOT NULL, actor_issuer VARCHAR(255) NOT NULL, actor_subject VARCHAR(255) NOT NULL, action VARCHAR(32) NOT NULL, created_at DATETIME NOT NULL, INDEX idx_saas_lifecycle_org (organization_id,created_at), CONSTRAINT fk_saas_lifecycle_draft FOREIGN KEY (draft_id) REFERENCES saas_connector_drafts(id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Connector lifecycle audit must be retained.'); }
    public function isTransactional(): bool { return false; }
}
