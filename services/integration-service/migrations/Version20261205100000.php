<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205100000 extends AbstractMigration
{
    public function up(Schema $schema):void
    {
        $this->addSql('CREATE TABLE integration_mappings (connection_id CHAR(36) NOT NULL, version INT NOT NULL, rules JSON NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(connection_id,version), FOREIGN KEY(connection_id) REFERENCES integration_connections(id)) ENGINE=InnoDB');
        $this->addSql('ALTER TABLE integration_jobs ADD mapping_version INT NOT NULL DEFAULT 0');
    }
    public function down(Schema $schema):void
    {
        $this->addSql('ALTER TABLE integration_jobs DROP mapping_version');
        $this->addSql('DROP TABLE integration_mappings');
    }
    public function isTransactional():bool{return false;}
}
