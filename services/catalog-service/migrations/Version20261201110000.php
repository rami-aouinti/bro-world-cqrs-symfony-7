<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201110000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_promotions (id CHAR(36) PRIMARY KEY, product_id CHAR(36) NOT NULL, name VARCHAR(160) NOT NULL, kind VARCHAR(16) NOT NULL, amount INT NOT NULL, currency CHAR(3) NOT NULL, starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, INDEX promotion_lookup(product_id,active,starts_at,ends_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema):void {$this->addSql('DROP TABLE catalog_promotions');}
 public function isTransactional():bool{return false;}
}
