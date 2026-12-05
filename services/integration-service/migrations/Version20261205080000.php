<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205080000 extends AbstractMigration
{
    public function up(Schema $schema):void
    {
        $this->addSql('ALTER TABLE integration_jobs ADD delta_from DATETIME(6) DEFAULT NULL, ADD delta_until DATETIME(6) DEFAULT NULL');
        $this->addSql('CREATE TABLE integration_sync_policies (connection_id CHAR(36) PRIMARY KEY, policy JSON NOT NULL, version INT NOT NULL, updated_at DATETIME NOT NULL, FOREIGN KEY(connection_id) REFERENCES integration_connections(id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema):void
    {
        $this->addSql('DROP TABLE integration_sync_policies');
        $this->addSql('ALTER TABLE integration_jobs DROP delta_from, DROP delta_until');
    }
    public function isTransactional():bool{return false;}
}
