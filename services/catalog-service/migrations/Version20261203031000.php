<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261203031000 extends AbstractMigration
{
 public function getDescription():string{return 'Durable catalog export jobs with leased processing and bounded retention';}
 public function up(Schema $schema):void{
  $this->addSql("CREATE TABLE catalog_export_jobs (id CHAR(36) NOT NULL PRIMARY KEY, owner_hash CHAR(64) NOT NULL, criteria JSON NOT NULL, status VARCHAR(16) NOT NULL, processed INT NOT NULL DEFAULT 0, attempt INT NOT NULL DEFAULT 0, lease_token CHAR(36) DEFAULT NULL, lease_until DATETIME DEFAULT NULL, document LONGBLOB DEFAULT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, INDEX idx_export_queue(status,lease_until,created_at), INDEX idx_export_owner(owner_hash,created_at), INDEX idx_export_expiry(expires_at)) ENGINE=InnoDB");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE catalog_export_jobs');}
 public function isTransactional():bool{return false;}
}
