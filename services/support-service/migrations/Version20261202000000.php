<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202000000 extends AbstractMigration {
 public function up(Schema $schema):void{$this->addSql('CREATE TABLE service_probe (id CHAR(36) NOT NULL PRIMARY KEY, created_at DATETIME(6) NOT NULL) ENGINE=InnoDB');}
 public function down(Schema $schema):void{$this->addSql('DROP TABLE service_probe');}
 public function isTransactional():bool{return false;}
}
