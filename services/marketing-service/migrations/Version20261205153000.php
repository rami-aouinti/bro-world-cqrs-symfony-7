<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205153000 extends AbstractMigration{
 public function up(Schema $schema):void{
  $this->addSql("ALTER TABLE marketing_workflows ADD enabled TINYINT(1) NOT NULL DEFAULT 0, ADD activated_at DATETIME(6) NULL, ADD activation_payload JSON NULL");
  $this->addSql("CREATE TABLE marketing_workflow_runs (workflow_id CHAR(36) NOT NULL, workflow_version INT UNSIGNED NOT NULL, subscription_id CHAR(36) NOT NULL, plan_id CHAR(36) NOT NULL, created_at DATETIME(6) NOT NULL, PRIMARY KEY(workflow_id,subscription_id), UNIQUE KEY workflow_plan(plan_id)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE marketing_workflow_runs');$this->addSql('ALTER TABLE marketing_workflows DROP enabled, DROP activated_at, DROP activation_payload');}
 public function isTransactional():bool{return false;}
}
