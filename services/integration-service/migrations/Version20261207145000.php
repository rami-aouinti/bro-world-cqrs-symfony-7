<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207145000 extends AbstractMigration
{
    public function getDescription(): string { return 'Tenant sync execution lease and fencing metadata'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_sync_jobs ADD execution_token CHAR(36) DEFAULT NULL, ADD lease_until DATETIME DEFAULT NULL, ADD heartbeat_at DATETIME DEFAULT NULL, ADD attempt_count INT UNSIGNED NOT NULL DEFAULT 0, ADD INDEX idx_saas_sync_lease (status,lease_until)');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Execution history must be retained.'); }
    public function isTransactional(): bool { return false; }
}
