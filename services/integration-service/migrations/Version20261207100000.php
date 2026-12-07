<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207100000 extends AbstractMigration
{
    public function getDescription(): string { return 'Add stable opaque member identifiers to SaaS memberships'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_memberships ADD member_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL');
        $this->addSql('UPDATE saas_memberships SET member_id=UUID() WHERE member_id IS NULL');
        $this->addSql('ALTER TABLE saas_memberships MODIFY member_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, ADD UNIQUE KEY uniq_saas_member_id (member_id)');
    }
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Member identifiers must remain stable.');
    }
    public function isTransactional(): bool { return false; }
}
