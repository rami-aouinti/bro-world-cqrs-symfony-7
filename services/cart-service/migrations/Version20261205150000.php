<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205150000 extends AbstractMigration {
 public function up(Schema $schema):void{
  $this->addSql("CREATE TABLE cart_recovery_consents (owner_hash CHAR(64) PRIMARY KEY, email VARCHAR(254) NULL, locale CHAR(2) NOT NULL, enabled TINYINT(1) NOT NULL, generation CHAR(36) NOT NULL, changed_at DATETIME(6) NOT NULL) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
  $this->addSql("CREATE TABLE cart_recovery_deliveries (id CHAR(36) PRIMARY KEY, owner_hash CHAR(64) NOT NULL, cart_version INT UNSIGNED NOT NULL, generation CHAR(36) NOT NULL, status VARCHAR(24) NOT NULL, attempts INT UNSIGNED NOT NULL DEFAULT 0, next_attempt_at DATETIME(6) NOT NULL, created_at DATETIME(6) NOT NULL, UNIQUE KEY recovery_once(owner_hash,cart_version), INDEX recovery_due(status,next_attempt_at)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE cart_recovery_deliveries');$this->addSql('DROP TABLE cart_recovery_consents');}
 public function isTransactional():bool{return false;}
}
