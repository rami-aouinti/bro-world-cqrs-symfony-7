<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207050000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Sandbox billing customer bindings and durable checkout reservations';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE saas_stripe_test_customers (organization_id CHAR(36) NOT NULL PRIMARY KEY, customer_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, created_at DATETIME NOT NULL, UNIQUE KEY uniq_saas_stripe_test_customer (customer_id), CONSTRAINT fk_saas_test_customer_org FOREIGN KEY (organization_id) REFERENCES saas_organizations(id) ON DELETE RESTRICT) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE saas_stripe_test_checkouts (id CHAR(36) NOT NULL PRIMARY KEY, organization_id CHAR(36) NOT NULL, customer_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, plan VARCHAR(24) NOT NULL, price_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, session_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE KEY uniq_saas_test_checkout_org (organization_id), UNIQUE KEY uniq_saas_test_checkout_session (session_id), CONSTRAINT fk_saas_test_checkout_org FOREIGN KEY (organization_id) REFERENCES saas_stripe_test_customers(organization_id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Billing bindings and checkout reservations cannot be safely dropped.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
