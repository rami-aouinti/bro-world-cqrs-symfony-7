<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207070000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_stripe_test_subscriptions ADD observation_started_at DATETIME(6) DEFAULT NULL');
        $this->addSql('UPDATE saas_stripe_test_subscriptions SET observation_started_at = observed_at WHERE observation_started_at IS NULL');
        $this->addSql('ALTER TABLE saas_stripe_test_subscriptions MODIFY observation_started_at DATETIME(6) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Observation ordering must be retained.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
