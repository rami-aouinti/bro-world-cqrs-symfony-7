<?php
declare(strict_types=1);
namespace App\Notification\Migration;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202030000 extends AbstractMigration {
 public function up(Schema $schema):void{
  $this->addSql("CREATE TABLE notifications (id CHAR(36) PRIMARY KEY, actor_hash CHAR(64) NOT NULL, request_hash CHAR(64) NOT NULL, channel VARCHAR(10) NOT NULL, payload JSON NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'queued', attempts INT NOT NULL DEFAULT 0, available_at DATETIME(6) NOT NULL, lease_until DATETIME(6) NULL, lease_token CHAR(36) NULL, created_at DATETIME(6) NOT NULL, completed_at DATETIME(6) NULL, INDEX pending_jobs(status,available_at), INDEX lease_jobs(status,lease_until), INDEX actor_created(actor_hash,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $this->addSql("CREATE TABLE notification_events (sequence BIGINT AUTO_INCREMENT PRIMARY KEY, notification_id CHAR(36) NOT NULL, event_type VARCHAR(32) NOT NULL, occurred_at DATETIME(6) NOT NULL, INDEX notification_history(notification_id,sequence)) ENGINE=InnoDB");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE notification_events');$this->addSql('DROP TABLE notifications');}
 public function isTransactional():bool{return false;}
}
