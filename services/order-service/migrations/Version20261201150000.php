<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201150000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE IF NOT EXISTS order_coupons (code VARCHAR(32) PRIMARY KEY, currency CHAR(3) NOT NULL, kind VARCHAR(10) NOT NULL, amount INT NOT NULL, minimum_cents BIGINT NOT NULL, starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, max_uses INT NOT NULL, per_customer INT NOT NULL, eligible_products JSON NOT NULL, active TINYINT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('CREATE TABLE IF NOT EXISTS order_coupon_claims (order_id CHAR(36) PRIMARY KEY, code VARCHAR(32) NOT NULL, owner_hash CHAR(64) NOT NULL, discount_cents BIGINT NOT NULL, created_at DATETIME NOT NULL, INDEX coupon_usage(code,owner_hash), FOREIGN KEY(code) REFERENCES order_coupons(code)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema):void {$this->addSql('DROP TABLE order_coupon_claims');$this->addSql('DROP TABLE order_coupons');}
 public function isTransactional():bool{return false;}
}
