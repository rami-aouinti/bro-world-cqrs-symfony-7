<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207146000 extends AbstractMigration
{
    public function getDescription(): string { return 'Persist tenant sync retry eligibility'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_sync_jobs ADD retry_at DATETIME DEFAULT NULL, ADD last_error_code VARCHAR(40) DEFAULT NULL, ADD INDEX idx_saas_sync_retry (status,dispatched_at,retry_at)');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Retry history must be retained.'); }
    public function isTransactional(): bool { return false; }
}
