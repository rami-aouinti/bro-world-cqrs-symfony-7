<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201100000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_product_content (product_id CHAR(36) PRIMARY KEY, content JSON NOT NULL, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_product_suppliers (product_id CHAR(36) NOT NULL, supplier_id CHAR(36) NOT NULL, supplier_sku VARCHAR(160) NOT NULL, purchase_cents BIGINT NOT NULL, currency CHAR(3) NOT NULL, lead_days INT NOT NULL, PRIMARY KEY(product_id,supplier_id), FOREIGN KEY(supplier_id) REFERENCES catalog_suppliers(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_content_history (id CHAR(36) PRIMARY KEY, product_id CHAR(36) NOT NULL, content JSON NOT NULL, created_at DATETIME(6) NOT NULL, INDEX product_history(product_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema):void {foreach(['catalog_content_history','catalog_product_suppliers','catalog_product_content'] as $t)$this->addSql('DROP TABLE '.$t);}
 public function isTransactional():bool{return false;}
}
