<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202194500 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE payment_sandbox_attempts ADD last_checked_at DATETIME DEFAULT NULL, ADD INDEX sandbox_provider_ref(provider,provider_reference)');
        $this->addSql('ALTER TABLE payment_sandbox_refunds ADD last_checked_at DATETIME DEFAULT NULL');
        $this->addSql('CREATE TABLE payment_sandbox_webhook_jobs(provider VARCHAR(16) NOT NULL,event_id VARCHAR(128) NOT NULL,provider_reference VARCHAR(255) NOT NULL,created_at DATETIME NOT NULL,processed_at DATETIME DEFAULT NULL,next_retry_at DATETIME DEFAULT NULL,attempts INT NOT NULL DEFAULT 0,PRIMARY KEY(provider,event_id),INDEX sandbox_webhook_pending(processed_at,next_retry_at,created_at)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void {$this->throwIrreversibleMigrationException('Webhook job audit must be retained');}
    public function isTransactional(): bool {return false;}
}
