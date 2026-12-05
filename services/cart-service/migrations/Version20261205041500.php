<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205041500 extends AbstractMigration {
 public function up(Schema $schema):void{
  $this->addSql("CREATE TABLE customer_cart_snapshots (owner_hash CHAR(64) PRIMARY KEY, items JSON NOT NULL, version INT UNSIGNED NOT NULL, updated_at DATETIME(6) NOT NULL, item_count INT UNSIGNED NOT NULL, INDEX cart_activity(item_count,updated_at)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE customer_cart_snapshots');}
 public function isTransactional():bool{return false;}
}
