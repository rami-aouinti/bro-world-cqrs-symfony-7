<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Establish isolated SaaS organization and membership registry; existing commerce remains unchanged';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE saas_organizations (id CHAR(36) NOT NULL PRIMARY KEY, name VARCHAR(160) NOT NULL, slug VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'pending', created_at DATETIME NOT NULL, UNIQUE KEY uniq_saas_org_slug (slug)) ENGINE=InnoDB");
        $this->addSql("CREATE TABLE saas_memberships (organization_id CHAR(36) NOT NULL, issuer VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, role VARCHAR(16) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (organization_id, issuer, subject), INDEX idx_saas_identity (issuer, subject), CONSTRAINT fk_saas_membership_org FOREIGN KEY (organization_id) REFERENCES saas_organizations (id) ON DELETE RESTRICT) ENGINE=InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Organization membership data must not be deleted by an automated rollback.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
