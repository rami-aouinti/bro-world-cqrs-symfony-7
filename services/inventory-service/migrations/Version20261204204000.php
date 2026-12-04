<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204204000 extends AbstractMigration
{
    public function up(Schema $schema): void { $this->addSql('CREATE TABLE enterprise_inbox (event_id CHAR(36) PRIMARY KEY, fingerprint CHAR(64) NOT NULL, received_at DATETIME NOT NULL) ENGINE=InnoDB'); }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE enterprise_inbox'); }
    public function isTransactional(): bool { return false; }
}
