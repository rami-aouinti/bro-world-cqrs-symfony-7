<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207060000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE saas_stripe_test_subscriptions (organization_id CHAR(36) NOT NULL PRIMARY KEY, subscription_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, plan VARCHAR(24) NOT NULL, status VARCHAR(24) NOT NULL, access_until DATETIME DEFAULT NULL, cancel_at_period_end TINYINT(1) NOT NULL, observed_at DATETIME NOT NULL, UNIQUE KEY uniq_saas_test_subscription (subscription_id), CONSTRAINT fk_saas_test_subscription_org FOREIGN KEY (organization_id) REFERENCES saas_stripe_test_customers(organization_id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Sandbox billing reconciliation history must be retained.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
