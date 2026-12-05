<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205170000 extends AbstractMigration {
 public function up(Schema $schema):void {$this->addSql('ALTER TABLE cms_media ADD content_hash CHAR(64) DEFAULT NULL, ADD INDEX idx_cms_hash(content_hash)');}
 public function down(Schema $schema):void {$this->addSql('ALTER TABLE cms_media DROP INDEX idx_cms_hash, DROP content_hash');}
 public function isTransactional():bool{return false;}
}
