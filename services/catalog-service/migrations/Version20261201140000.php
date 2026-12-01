<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201140000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE IF NOT EXISTS catalog_bundle_components (bundle_id CHAR(36) NOT NULL, component_id CHAR(36) NOT NULL, quantity INT UNSIGNED NOT NULL, PRIMARY KEY(bundle_id,component_id), INDEX component_bundle(component_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema):void {$this->addSql('DROP TABLE catalog_bundle_components');}
 public function isTransactional():bool{return false;}
}
