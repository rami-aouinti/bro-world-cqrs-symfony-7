<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207040000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add billing event deduplication registry, separated by provider and environment';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE saas_billing_events (provider VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, live_mode TINYINT(1) NOT NULL, event_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, event_type VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, received_at DATETIME NOT NULL, processed_at DATETIME DEFAULT NULL, PRIMARY KEY(provider, live_mode, event_id), INDEX idx_saas_billing_pending(processed_at, received_at)) ENGINE=InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Billing event deduplication history must not be discarded.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
