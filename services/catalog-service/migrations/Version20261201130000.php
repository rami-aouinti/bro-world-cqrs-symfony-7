<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201130000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_media (id CHAR(36) PRIMARY KEY, product_id CHAR(36) NOT NULL, object_key VARCHAR(160) NOT NULL UNIQUE, mime VARCHAR(32) NOT NULL, bytes INT NOT NULL, width INT NOT NULL, height INT NOT NULL, alt_text VARCHAR(255) NOT NULL, position INT NOT NULL DEFAULT 0, status VARCHAR(16) NOT NULL, created_at DATETIME NOT NULL, INDEX product_media(product_id,status,position)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema):void {$this->addSql('DROP TABLE catalog_media');}
 public function isTransactional():bool{return false;}
}
