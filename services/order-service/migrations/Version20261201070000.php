<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201070000 extends AbstractMigration {
 public function up(Schema $schema):void {
 $this->addSql('CREATE TABLE shop_orders (id CHAR(36) PRIMARY KEY, owner_hash CHAR(64) NOT NULL, request_hash CHAR(64) NOT NULL, status VARCHAR(32) NOT NULL, cents BIGINT NOT NULL, currency CHAR(3) NOT NULL, items JSON NOT NULL, shipping JSON NOT NULL, payment_choice VARCHAR(16) DEFAULT NULL, last_error VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, INDEX owner_orders(owner_hash,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 $this->addSql('CREATE TABLE order_steps (order_id CHAR(36) NOT NULL, product_id CHAR(36) NOT NULL, reservation_id CHAR(36) NOT NULL, quantity INT NOT NULL, status VARCHAR(24) NOT NULL, PRIMARY KEY(order_id,product_id)) ENGINE=InnoDB');
 }
 public function down(Schema $schema):void {$this->addSql('DROP TABLE order_steps');$this->addSql('DROP TABLE shop_orders');}
 public function isTransactional():bool{return false;}
}
