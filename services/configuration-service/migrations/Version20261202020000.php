<?php
declare(strict_types=1);
namespace App\Configuration\Migration;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202020000 extends AbstractMigration {
 public function up(Schema $schema):void{
  $this->addSql('CREATE TABLE shop_configuration (id INT PRIMARY KEY, settings JSON NOT NULL, version INT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('INSERT INTO shop_configuration(id,settings,updated_at) VALUES(1,?,UTC_TIMESTAMP())',[\App\Configuration\ConfigurationValidator::DEFAULTS]);
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE shop_configuration');}
 public function isTransactional():bool{return false;}
}
