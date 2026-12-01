<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201120000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_reviews (id CHAR(36) PRIMARY KEY, product_id CHAR(36) NOT NULL, owner_hash CHAR(64) NOT NULL, rating TINYINT UNSIGNED NOT NULL, comment VARCHAR(2000) NOT NULL, display_name VARCHAR(80) NOT NULL, status VARCHAR(16) NOT NULL, created_at DATETIME(6) NOT NULL, updated_at DATETIME(6) NOT NULL, UNIQUE KEY product_owner(product_id,owner_hash), INDEX review_public(product_id,status,updated_at), INDEX review_moderation(status,updated_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_review_audit (id CHAR(36) PRIMARY KEY, review_id CHAR(36) NOT NULL, actor_hash CHAR(64) NOT NULL, action VARCHAR(24) NOT NULL, created_at DATETIME(6) NOT NULL, INDEX review_history(review_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema):void {$this->addSql('DROP TABLE catalog_review_audit');$this->addSql('DROP TABLE catalog_reviews');}
 public function isTransactional():bool{return false;}
}
