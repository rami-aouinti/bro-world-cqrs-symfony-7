<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205090000 extends AbstractMigration
{
    public function up(Schema $schema):void{$this->addSql('CREATE TABLE integration_schedules (connection_id CHAR(36) PRIMARY KEY, operation VARCHAR(32) NOT NULL, interval_minutes INT NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 0, next_run_at DATETIME NOT NULL, last_job_id CHAR(36) DEFAULT NULL, last_error VARCHAR(64) DEFAULT NULL, FOREIGN KEY(connection_id) REFERENCES integration_connections(id), INDEX due(enabled,next_run_at)) ENGINE=InnoDB');}
    public function down(Schema $schema):void{$this->addSql('DROP TABLE integration_schedules');}
    public function isTransactional():bool{return false;}
}
