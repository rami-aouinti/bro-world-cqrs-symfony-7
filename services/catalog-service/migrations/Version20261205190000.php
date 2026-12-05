<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205190000 extends AbstractMigration
{
 public function up(Schema $schema):void{$this->addSql('ALTER TABLE catalog_media ADD source_media_id CHAR(36) DEFAULT NULL, ADD INDEX idx_catalog_media_source (source_media_id,product_id)');}
 public function down(Schema $schema):void{$this->addSql('ALTER TABLE catalog_media DROP INDEX idx_catalog_media_source, DROP source_media_id');}
 public function isTransactional():bool{return false;}
}
