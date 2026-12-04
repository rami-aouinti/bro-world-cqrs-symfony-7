<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204201000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE enterprise_inbox (event_id CHAR(36) PRIMARY KEY, fingerprint CHAR(64) NOT NULL, received_at DATETIME NOT NULL) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE enterprise_audit_history (event_id CHAR(36) PRIMARY KEY, service VARCHAR(32) NOT NULL, record_id CHAR(36) NOT NULL, version INT NOT NULL, status VARCHAR(32) NOT NULL, occurred_at DATETIME NOT NULL, UNIQUE KEY audit_record_version(service,record_id,version)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE enterprise_audit_history');
        $this->addSql('DROP TABLE enterprise_inbox');
    }
    public function isTransactional(): bool { return false; }
}
