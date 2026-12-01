<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201070000 extends AbstractMigration {
 public function up(Schema $schema):void {
 $this->addSql('CREATE TABLE shop_payments (order_id CHAR(36) PRIMARY KEY, owner_hash CHAR(64) NOT NULL, cents BIGINT NOT NULL, currency CHAR(3) NOT NULL, status VARCHAR(24) NOT NULL, created_at DATETIME NOT NULL) ENGINE=InnoDB');
 }
 public function down(Schema $schema):void {$this->addSql('DROP TABLE shop_payments');}
 public function isTransactional():bool{return false;}
}
