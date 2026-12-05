<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205110000 extends AbstractMigration
{
    public function up(Schema $schema):void
    {
        $this->addSql('CREATE TABLE integration_webhooks (connection_id CHAR(36) PRIMARY KEY, secret_ciphertext TEXT NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 0, updated_at DATETIME NOT NULL, FOREIGN KEY(connection_id) REFERENCES integration_connections(id)) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE integration_webhook_receipts (connection_id CHAR(36) NOT NULL, event_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, fingerprint CHAR(64) NOT NULL, received_at DATETIME NOT NULL, job_id CHAR(36) DEFAULT NULL, status VARCHAR(16) NOT NULL, PRIMARY KEY(connection_id,event_id), INDEX pending(status,received_at), FOREIGN KEY(connection_id) REFERENCES integration_connections(id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema):void
    {
        $this->addSql('DROP TABLE integration_webhook_receipts');
        $this->addSql('DROP TABLE integration_webhooks');
    }
    public function isTransactional():bool{return false;}
}
