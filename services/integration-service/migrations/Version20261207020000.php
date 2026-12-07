<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add SaaS subscription registry without enabling live billing';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE saas_subscriptions (organization_id CHAR(36) NOT NULL PRIMARY KEY, plan VARCHAR(24) NOT NULL, status VARCHAR(24) NOT NULL DEFAULT 'pending', provider_customer_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, provider_subscription_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, access_until DATETIME DEFAULT NULL, updated_at DATETIME NOT NULL, UNIQUE KEY uniq_saas_provider_subscription (provider_subscription_id), CONSTRAINT fk_saas_subscription_org FOREIGN KEY (organization_id) REFERENCES saas_organizations(id) ON DELETE RESTRICT) ENGINE=InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Subscription history must not be deleted by an automated rollback.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
