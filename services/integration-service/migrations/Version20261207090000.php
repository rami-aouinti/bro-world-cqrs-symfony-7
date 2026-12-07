<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207090000 extends AbstractMigration
{
    public function getDescription(): string { return 'Create transactional SaaS membership audit trail'; }
    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE saas_membership_audit (id CHAR(36) NOT NULL PRIMARY KEY, organization_id CHAR(36) NOT NULL, actor_issuer VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, actor_subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, target_issuer VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, target_subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, action VARCHAR(32) NOT NULL, previous_role VARCHAR(16) DEFAULT NULL, next_role VARCHAR(16) DEFAULT NULL, created_at DATETIME NOT NULL, INDEX idx_saas_audit_org (organization_id,created_at,id), CONSTRAINT fk_saas_audit_org FOREIGN KEY (organization_id) REFERENCES saas_organizations(id) ON DELETE RESTRICT) ENGINE=InnoDB");
    }
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Membership audit history must not be deleted automatically.');
    }
    public function isTransactional(): bool { return false; }
}
