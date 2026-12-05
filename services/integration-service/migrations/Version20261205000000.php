<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205000000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE integration_connections (id CHAR(36) NOT NULL PRIMARY KEY, connector VARCHAR(32) NOT NULL, name VARCHAR(160) NOT NULL, endpoint VARCHAR(2048) NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME(6) NOT NULL) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE integration_jobs (id CHAR(36) NOT NULL PRIMARY KEY, connection_id CHAR(36) NOT NULL, operation VARCHAR(64) NOT NULL, status VARCHAR(32) NOT NULL, created_at DATETIME(6) NOT NULL, INDEX integration_jobs_status (status, created_at), FOREIGN KEY (connection_id) REFERENCES integration_connections(id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE integration_jobs');
        $this->addSql('DROP TABLE integration_connections');
    }
    public function isTransactional(): bool { return false; }
}
