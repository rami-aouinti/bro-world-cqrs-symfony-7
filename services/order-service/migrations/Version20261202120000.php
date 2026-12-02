<?php
declare(strict_types=1);
namespace App\\Shared\\Infrastructure\\Persistence\\Doctrine\\Migrations;
use Doctrine\\DBAL\\Schema\\Schema;
use Doctrine\\Migrations\\AbstractMigration;
final class Version20261202120000 extends AbstractMigration
{
 public function up(Schema $schema): void
 {
  $this->addSql("ALTER TABLE shop_orders ADD shipment_status VARCHAR(24) DEFAULT NULL, ADD carrier VARCHAR(80) DEFAULT NULL, ADD tracking_number VARCHAR(120) DEFAULT NULL, ADD shipped_at DATETIME DEFAULT NULL, ADD delivered_at DATETIME DEFAULT NULL");
  $this->addSql("CREATE TABLE order_shipment_history (
   id BIGINT AUTO_INCREMENT NOT NULL,
   order_id CHAR(36) NOT NULL,
   from_status VARCHAR(24) DEFAULT NULL,
   to_status VARCHAR(24) NOT NULL,
   carrier VARCHAR(80) DEFAULT NULL,
   tracking_number VARCHAR(120) DEFAULT NULL,
   actor_id VARCHAR(128) NOT NULL,
   created_at DATETIME NOT NULL,
   PRIMARY KEY(id),
   INDEX order_shipment_history_order(order_id,id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 }
 public function down(Schema $schema): void
 {
  $this->throwIrreversibleMigrationException('Shipment audit history must not be discarded');
 }
 public function isTransactional(): bool { return false; }
}
