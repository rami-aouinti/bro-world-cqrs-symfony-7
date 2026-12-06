<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261206012000 extends AbstractMigration
{
 public function up(Schema $schema):void{
  $this->addSql('CREATE TABLE catalog_pricing_outbox (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,event_id CHAR(36) NOT NULL UNIQUE,product_id CHAR(36) NOT NULL,event_type VARCHAR(80) NOT NULL,payload JSON NOT NULL,created_at DATETIME(6) NOT NULL,published_at DATETIME(6) DEFAULT NULL,INDEX idx_pricing_pending(published_at,id)) ENGINE=InnoDB');
  $this->addSql('CREATE TABLE catalog_pricing_inbox (event_id CHAR(36) PRIMARY KEY,processed_at DATETIME(6) NOT NULL) ENGINE=InnoDB');
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE catalog_pricing_inbox');$this->addSql('DROP TABLE catalog_pricing_outbox');}
 public function isTransactional():bool{return false;}
}
