<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205040000 extends AbstractMigration {
 public function up(Schema $schema):void{
  $this->addSql("CREATE TABLE newsletter_automations (id CHAR(36) PRIMARY KEY, template_id CHAR(36) NOT NULL, delay_minutes INT NOT NULL, enabled TINYINT NOT NULL DEFAULT 0, activated_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE KEY automation_template(template_id)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
  $this->addSql("CREATE TABLE newsletter_automation_runs (automation_id CHAR(36) NOT NULL, subscription_id CHAR(36) NOT NULL, plan_id CHAR(36) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(automation_id,subscription_id), UNIQUE KEY automation_plan(plan_id)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE newsletter_automation_runs');$this->addSql('DROP TABLE newsletter_automations');}
 public function isTransactional():bool{return false;}
}
