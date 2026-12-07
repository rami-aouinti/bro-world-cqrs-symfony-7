<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207110000 extends AbstractMigration
{
    public function getDescription(): string { return 'Isolate SaaS connector drafts and encrypted secrets from platform execution tables'; }
    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE saas_connector_drafts (id CHAR(36) NOT NULL PRIMARY KEY, organization_id CHAR(36) NOT NULL, connector VARCHAR(32) NOT NULL, name VARCHAR(160) NOT NULL, endpoint VARCHAR(253) NOT NULL, credentials_ciphertext TEXT NOT NULL, created_at DATETIME NOT NULL, INDEX idx_saas_drafts_org (organization_id,id), CONSTRAINT fk_saas_drafts_org FOREIGN KEY (organization_id) REFERENCES saas_organizations(id) ON DELETE RESTRICT) ENGINE=InnoDB");
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Encrypted customer configurations must not be discarded.'); }
    public function isTransactional(): bool { return false; }
}
