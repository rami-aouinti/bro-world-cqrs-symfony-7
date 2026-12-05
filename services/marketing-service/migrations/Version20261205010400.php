<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205010400 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('ALTER TABLE newsletter_subscriptions ADD token_nonce CHAR(64) DEFAULT NULL, ADD confirm_expires_at DATETIME DEFAULT NULL');
  $this->addSql("CREATE TABLE newsletter_confirmation_outbox (id CHAR(36) PRIMARY KEY,subscription_id CHAR(36) NOT NULL,nonce CHAR(64) NOT NULL,created_at DATETIME NOT NULL,queued_at DATETIME DEFAULT NULL,INDEX pending_confirmation(queued_at,created_at)) ENGINE=InnoDB");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE newsletter_confirmation_outbox');$this->addSql('ALTER TABLE newsletter_subscriptions DROP token_nonce,DROP confirm_expires_at');}
 public function isTransactional():bool{return false;}
}
