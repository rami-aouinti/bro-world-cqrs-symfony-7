<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201080000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_categories (id CHAR(36) PRIMARY KEY, slug VARCHAR(160) NOT NULL UNIQUE, name VARCHAR(160) NOT NULL, description TEXT NOT NULL, parent_id CHAR(36) DEFAULT NULL, position INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, image_url VARCHAR(1000) DEFAULT NULL, FOREIGN KEY(parent_id) REFERENCES catalog_categories(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_brands (id CHAR(36) PRIMARY KEY, slug VARCHAR(160) NOT NULL UNIQUE, name VARCHAR(160) NOT NULL, description TEXT NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, image_url VARCHAR(1000) DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_product_categories (product_id CHAR(36) NOT NULL, category_id CHAR(36) NOT NULL, PRIMARY KEY(product_id,category_id), FOREIGN KEY(category_id) REFERENCES catalog_categories(id) ON DELETE RESTRICT) ENGINE=InnoDB');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_product_brands (product_id CHAR(36) PRIMARY KEY, brand_id CHAR(36) NOT NULL, FOREIGN KEY(brand_id) REFERENCES catalog_brands(id) ON DELETE RESTRICT) ENGINE=InnoDB');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_taxonomy_events (id CHAR(36) PRIMARY KEY, subject_id CHAR(36) NOT NULL, event_type VARCHAR(80) NOT NULL, payload JSON NOT NULL, created_at DATETIME(6) NOT NULL, INDEX taxonomy_subject(subject_id,created_at)) ENGINE=InnoDB');
  $this->addSql("INSERT INTO catalog_categories(id,slug,name,description) SELECT UUID(),v,v,'' FROM (SELECT DISTINCT LEFT(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.category')),160) v FROM catalog_feed_products WHERE JSON_TYPE(JSON_EXTRACT(payload,'$.category'))='STRING') t WHERE v<>'' ON DUPLICATE KEY UPDATE id=catalog_categories.id");
  $this->addSql("INSERT INTO catalog_brands(id,slug,name,description) SELECT UUID(),t.slug,t.name,'' FROM (SELECT CONCAT('feed-',LEFT(SHA2(LOWER(v),256),32)) AS slug, MIN(v) AS name FROM (SELECT LEFT(TRIM(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.brand'))),160) v FROM catalog_feed_products WHERE JSON_TYPE(JSON_EXTRACT(payload,'$.brand'))='STRING') src WHERE v<>'' GROUP BY CONCAT('feed-',LEFT(SHA2(LOWER(v),256),32))) t WHERE 1=1 ON DUPLICATE KEY UPDATE id=catalog_brands.id");
  $this->addSql("INSERT IGNORE INTO catalog_product_categories(product_id,category_id) SELECT f.product_id,c.id FROM catalog_feed_products f JOIN catalog_categories c ON c.slug=JSON_UNQUOTE(JSON_EXTRACT(f.payload,'$.category'))");
  $this->addSql("INSERT IGNORE INTO catalog_product_brands(product_id,brand_id) SELECT f.product_id,b.id FROM catalog_feed_products f JOIN catalog_brands b ON b.slug=CONCAT('feed-',LEFT(SHA2(LOWER(TRIM(JSON_UNQUOTE(JSON_EXTRACT(f.payload,'$.brand')))),256),32))");
 }
 public function down(Schema $schema):void {foreach(['catalog_taxonomy_events','catalog_product_brands','catalog_product_categories','catalog_brands','catalog_categories'] as $t)$this->addSql('DROP TABLE '.$t);}
 public function isTransactional():bool{return false;}
}
