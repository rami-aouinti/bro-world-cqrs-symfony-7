<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205000500 extends AbstractMigration
{
 public function up(Schema $schema):void{$this->addSql('CREATE TABLE catalog_banner_media (id CHAR(36) NOT NULL PRIMARY KEY, object_key VARCHAR(255) NOT NULL, mime VARCHAR(32) NOT NULL, bytes INT UNSIGNED NOT NULL, width INT UNSIGNED NOT NULL, height INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL, status VARCHAR(16) NOT NULL) ENGINE=InnoDB');}
 public function down(Schema $schema):void{$this->addSql('DROP TABLE catalog_banner_media');}
 public function isTransactional():bool{return false;}
}
