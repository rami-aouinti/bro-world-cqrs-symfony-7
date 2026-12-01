<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201215000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE payment_webhook_inbox(provider VARCHAR(16) NOT NULL,event_id VARCHAR(128) NOT NULL,event_type VARCHAR(128) NOT NULL,body_hash CHAR(64) NOT NULL,received_at DATETIME NOT NULL,PRIMARY KEY(provider,event_id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Webhook audit must be retained'); }
    public function isTransactional(): bool { return false; }
}
