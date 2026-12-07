<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207080000 extends AbstractMigration
{
    public function getDescription(): string { return 'Create identity-bound SaaS team invitations'; }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE saas_team_invitations (id CHAR(36) NOT NULL PRIMARY KEY, organization_id CHAR(36) NOT NULL, target_issuer VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, target_subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, role VARCHAR(16) NOT NULL, token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, accepted_at DATETIME DEFAULT NULL, revoked_at DATETIME DEFAULT NULL, UNIQUE KEY uniq_saas_invitation_token (token_hash), INDEX idx_saas_invitation_org (organization_id, expires_at), CONSTRAINT fk_saas_invitation_org FOREIGN KEY (organization_id) REFERENCES saas_organizations(id) ON DELETE RESTRICT) ENGINE=InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Team invitations must not be deleted automatically.');
    }

    public function isTransactional(): bool { return false; }
}
