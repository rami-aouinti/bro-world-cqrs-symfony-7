<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205040000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE integration_jobs ADD event_version INT NOT NULL DEFAULT 0');
        $this->addSql('CREATE TABLE enterprise_outbox (event_id CHAR(36) PRIMARY KEY, record_id CHAR(36) NOT NULL, version INT NOT NULL, status VARCHAR(32) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, published_at DATETIME DEFAULT NULL, attempts INT NOT NULL DEFAULT 0, last_error VARCHAR(255) DEFAULT NULL, UNIQUE KEY record_version(record_id,version), INDEX pending(published_at,available_at,created_at)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE enterprise_outbox');
        $this->addSql('ALTER TABLE integration_jobs DROP event_version');
    }
    public function isTransactional(): bool{return false;}
}
