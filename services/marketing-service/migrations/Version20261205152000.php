<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205152000 extends AbstractMigration{
 public function up(Schema $schema):void{$this->addSql("CREATE TABLE marketing_workflows (id CHAR(36) PRIMARY KEY,name VARCHAR(120) NOT NULL,graph JSON NOT NULL,version INT UNSIGNED NOT NULL,created_at DATETIME(6) NOT NULL,updated_at DATETIME(6) NOT NULL,INDEX workflow_updated(updated_at)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");}
 public function down(Schema $schema):void{$this->addSql('DROP TABLE marketing_workflows');}
 public function isTransactional():bool{return false;}
}
