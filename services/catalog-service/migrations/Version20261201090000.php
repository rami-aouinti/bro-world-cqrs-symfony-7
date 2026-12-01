<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201090000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_attribute_groups (id CHAR(36) PRIMARY KEY, code VARCHAR(80) NOT NULL UNIQUE, name VARCHAR(160) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_attributes (id CHAR(36) PRIMARY KEY, group_id CHAR(36) NOT NULL, code VARCHAR(80) NOT NULL UNIQUE, name VARCHAR(160) NOT NULL, FOREIGN KEY(group_id) REFERENCES catalog_attribute_groups(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_attribute_options (id CHAR(36) PRIMARY KEY, attribute_id CHAR(36) NOT NULL, label VARCHAR(160) NOT NULL, UNIQUE KEY attribute_label(attribute_id,label), FOREIGN KEY(attribute_id) REFERENCES catalog_attributes(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_product_attribute_options (product_id CHAR(36) NOT NULL, attribute_id CHAR(36) NOT NULL, option_id CHAR(36) NOT NULL, PRIMARY KEY(product_id,attribute_id), FOREIGN KEY(attribute_id) REFERENCES catalog_attributes(id), FOREIGN KEY(option_id) REFERENCES catalog_attribute_options(id)) ENGINE=InnoDB');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_variants (product_id CHAR(36) PRIMARY KEY, parent_id CHAR(36) NOT NULL, combination_hash CHAR(64) NOT NULL, sku VARCHAR(64) NOT NULL UNIQUE, image_url VARCHAR(1000) DEFAULT NULL, UNIQUE KEY parent_combination(parent_id,combination_hash)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema):void {foreach(['catalog_variants','catalog_product_attribute_options','catalog_attribute_options','catalog_attributes','catalog_attribute_groups'] as $t)$this->addSql('DROP TABLE '.$t);}
 public function isTransactional():bool{return false;}
}
