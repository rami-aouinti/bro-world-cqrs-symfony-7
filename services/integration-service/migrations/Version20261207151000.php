<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207151000 extends AbstractMigration
{
    public function getDescription(): string { return 'Tenant registry presence tracking without deletion'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_sync_product_registry ADD missing_since DATETIME DEFAULT NULL, ADD missing_full_count INT UNSIGNED NOT NULL DEFAULT 0, ADD INDEX idx_saas_registry_missing (organization_id,draft_id,credential_version,missing_since)');
        $this->addSql('ALTER TABLE saas_sync_jobs ADD newly_missing_count INT UNSIGNED NOT NULL DEFAULT 0, ADD reappeared_count INT UNSIGNED NOT NULL DEFAULT 0');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Presence history must be retained.'); }
    public function isTransactional(): bool { return false; }
}
