<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205010100 extends AbstractMigration
{
    public function getDescription():string{return 'Newsletter consent lifecycle and append-only consent evidence';}
    public function up(Schema $schema):void {
        $this->addSql("CREATE TABLE newsletter_subscriptions (id CHAR(36) PRIMARY KEY,email VARCHAR(254) NOT NULL UNIQUE,locale VARCHAR(5) NOT NULL,status VARCHAR(20) NOT NULL,consent_version VARCHAR(32) NOT NULL,requested_at DATETIME NOT NULL,confirmed_at DATETIME DEFAULT NULL,unsubscribed_at DATETIME DEFAULT NULL,INDEX newsletter_status(status)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin ENGINE=InnoDB");
        $this->addSql("CREATE TABLE newsletter_consent_events (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,subscription_id CHAR(36) NOT NULL,event_type VARCHAR(24) NOT NULL,consent_version VARCHAR(32) NOT NULL,occurred_at DATETIME NOT NULL,INDEX newsletter_history(subscription_id,id)) ENGINE=InnoDB");
    }
    public function down(Schema $schema):void{$this->addSql('DROP TABLE newsletter_consent_events');$this->addSql('DROP TABLE newsletter_subscriptions');}
    public function isTransactional():bool{return false;}
}
