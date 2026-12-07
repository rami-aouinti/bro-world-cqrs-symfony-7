<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207142000 extends AbstractMigration
{
    public function getDescription(): string { return 'Persist tenant sync watermarks and immutable job windows'; }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_sync_jobs ADD window_from DATETIME DEFAULT NULL, ADD window_until DATETIME DEFAULT NULL, ADD INDEX idx_saas_sync_org_created (organization_id,created_at)');
        $this->addSql('CREATE TABLE saas_sync_cursors (organization_id CHAR(36) NOT NULL, draft_id CHAR(36) NOT NULL, credential_version INT UNSIGNED NOT NULL, watermark DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(organization_id,draft_id), CONSTRAINT fk_saas_sync_cursor_draft FOREIGN KEY (organization_id,draft_id) REFERENCES saas_connector_drafts(organization_id,id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Synchronization watermarks must be retained.');
    }

    public function isTransactional(): bool { return false; }
}
