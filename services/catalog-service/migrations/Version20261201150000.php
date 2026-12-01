<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201150000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_price_tiers (product_id CHAR(36) NOT NULL, min_quantity INT NOT NULL, cents BIGINT NOT NULL, PRIMARY KEY(product_id,min_quantity)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema):void {$this->addSql('DROP TABLE catalog_price_tiers');}
 public function isTransactional():bool{return false;}
}
