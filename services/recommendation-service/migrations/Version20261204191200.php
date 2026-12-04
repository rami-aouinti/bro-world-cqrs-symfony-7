<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204191200 extends AbstractMigration
{
    public function up(Schema $schema):void
    {
        $this->addSql('CREATE TABLE recommendation_records (id CHAR(36) PRIMARY KEY, status VARCHAR(32) NOT NULL, version INT NOT NULL, payload JSON NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX record_created(created_at,id)) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE recommendation_records_events (record_id CHAR(36) NOT NULL, version INT NOT NULL, status VARCHAR(32) NOT NULL, actor_hash CHAR(64) NOT NULL, payload JSON NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(record_id,version)) ENGINE=InnoDB');
    }
    public function down(Schema $schema):void
    {
        $this->addSql('DROP TABLE recommendation_records_events');
        $this->addSql('DROP TABLE recommendation_records');
    }
    public function isTransactional():bool{return false;}
}
