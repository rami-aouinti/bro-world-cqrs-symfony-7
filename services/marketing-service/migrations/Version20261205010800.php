<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205010800 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql("CREATE TABLE newsletter_templates (id CHAR(36) PRIMARY KEY,version INT NOT NULL,name VARCHAR(120) NOT NULL,locale VARCHAR(5) NOT NULL,subject VARCHAR(180) NOT NULL,body TEXT NOT NULL,updated_at DATETIME NOT NULL,INDEX template_updated(updated_at,id)) DEFAULT CHARACTER SET utf8mb4 ENGINE=InnoDB");
  $this->addSql("CREATE TABLE newsletter_mail_plans (id CHAR(36) PRIMARY KEY,template_id CHAR(36) NOT NULL,template_version INT NOT NULL,payload JSON NOT NULL,scheduled_at DATETIME NOT NULL,status VARCHAR(20) NOT NULL,created_at DATETIME NOT NULL,INDEX plan_schedule(status,scheduled_at)) DEFAULT CHARACTER SET utf8mb4 ENGINE=InnoDB");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE newsletter_mail_plans');$this->addSql('DROP TABLE newsletter_templates');}
 public function isTransactional():bool{return false;}
}
