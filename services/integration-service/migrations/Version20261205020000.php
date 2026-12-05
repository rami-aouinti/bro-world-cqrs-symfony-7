<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205020000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE integration_jobs ADD idempotency_key VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, ADD attempts INT NOT NULL DEFAULT 0, ADD available_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6), ADD finished_at DATETIME(6) DEFAULT NULL, ADD lease_token CHAR(36) DEFAULT NULL, ADD lease_until DATETIME(6) DEFAULT NULL, ADD last_error VARCHAR(255) DEFAULT NULL, ADD UNIQUE INDEX integration_job_idempotency (connection_id,idempotency_key), ADD INDEX integration_job_claim (status,available_at,lease_until)');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE integration_jobs DROP INDEX integration_job_idempotency, DROP INDEX integration_job_claim, DROP idempotency_key, DROP attempts, DROP available_at, DROP finished_at, DROP lease_token, DROP lease_until, DROP last_error');
    }
    public function isTransactional(): bool { return false; }
}
