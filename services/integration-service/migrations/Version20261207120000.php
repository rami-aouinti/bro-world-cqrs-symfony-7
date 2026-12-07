<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207120000 extends AbstractMigration
{
    public function getDescription(): string { return 'Add bounded SaaS connector diagnostic attempts'; }
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE saas_connector_diagnostic_attempts (id CHAR(36) NOT NULL PRIMARY KEY, organization_id CHAR(36) NOT NULL, draft_id CHAR(36) NOT NULL, status VARCHAR(32) NOT NULL, started_at DATETIME NOT NULL, finished_at DATETIME DEFAULT NULL, INDEX idx_saas_diagnostics_org_time (organization_id,started_at), INDEX idx_saas_diagnostics_draft_time (draft_id,started_at), CONSTRAINT fk_saas_diagnostics_org FOREIGN KEY (organization_id) REFERENCES saas_organizations(id) ON DELETE RESTRICT, CONSTRAINT fk_saas_diagnostics_draft FOREIGN KEY (draft_id) REFERENCES saas_connector_drafts(id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Diagnostic history must not be discarded.'); }
    public function isTransactional(): bool { return false; }
}
