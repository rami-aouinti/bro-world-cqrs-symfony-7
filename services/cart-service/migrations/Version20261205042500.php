<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205042500 extends AbstractMigration {
 public function up(Schema $schema):void{
  $this->addSql("CREATE TABLE customer_purchases (order_id CHAR(36) PRIMARY KEY, owner_hash CHAR(64) NOT NULL, currency CHAR(3) NOT NULL, amount_minor BIGINT UNSIGNED NOT NULL, paid_at DATETIME(6) NOT NULL, INDEX purchase_owner(owner_hash,paid_at)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE customer_purchases');}
 public function isTransactional():bool{return false;}
}
