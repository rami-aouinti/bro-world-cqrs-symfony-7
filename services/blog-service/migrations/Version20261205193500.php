<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205193500 extends AbstractMigration
{
 public function up(Schema $schema):void{
  $this->addSql('CREATE TABLE cms_templates (id CHAR(36) PRIMARY KEY,name VARCHAR(100) NOT NULL,category VARCHAR(80) NOT NULL,html MEDIUMTEXT NOT NULL,version INT NOT NULL,updated_at DATETIME NOT NULL,deleted_at DATETIME DEFAULT NULL,INDEX cms_templates_search (deleted_at,category,updated_at)) ENGINE=InnoDB');
  $this->addSql('CREATE TABLE cms_template_versions (template_id CHAR(36) NOT NULL,version INT NOT NULL,name VARCHAR(100) NOT NULL,category VARCHAR(80) NOT NULL,html MEDIUMTEXT NOT NULL,created_at DATETIME NOT NULL,PRIMARY KEY(template_id,version),FOREIGN KEY(template_id) REFERENCES cms_templates(id)) ENGINE=InnoDB');
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE cms_template_versions');$this->addSql('DROP TABLE cms_templates');}
 public function isTransactional():bool{return false;}
}
