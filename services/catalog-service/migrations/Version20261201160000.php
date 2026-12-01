<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201160000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql("ALTER TABLE catalog_media ADD processing_status VARCHAR(16) NOT NULL DEFAULT 'pending', ADD processing_attempts INT NOT NULL DEFAULT 0, ADD processing_error VARCHAR(100) DEFAULT NULL, ADD INDEX media_processing(status,processing_status,created_at)");
  $this->addSql('CREATE TABLE catalog_media_variants (media_id CHAR(36) NOT NULL, size_name VARCHAR(16) NOT NULL, object_key VARCHAR(200) NOT NULL UNIQUE, width INT NOT NULL, height INT NOT NULL, bytes INT NOT NULL, PRIMARY KEY(media_id,size_name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema):void {$this->throwIrreversibleMigrationException('Remove stored derivatives explicitly before rollback');}
 public function isTransactional():bool{return false;}
}
