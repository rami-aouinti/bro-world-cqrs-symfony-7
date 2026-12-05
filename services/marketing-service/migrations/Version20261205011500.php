<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205011500 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql("CREATE TABLE newsletter_deliveries (id CHAR(36) PRIMARY KEY,plan_id CHAR(36) NOT NULL,subscription_id CHAR(36) NOT NULL,consent_nonce VARCHAR(64) NOT NULL,status VARCHAR(20) NOT NULL,attempts INT NOT NULL DEFAULT 0,next_attempt_at DATETIME NOT NULL,created_at DATETIME NOT NULL,UNIQUE KEY delivery_recipient(plan_id,subscription_id),INDEX delivery_due(status,next_attempt_at),CONSTRAINT newsletter_delivery_plan FOREIGN KEY(plan_id) REFERENCES newsletter_mail_plans(id)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE newsletter_deliveries');}
 public function isTransactional():bool{return false;}
}
