<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207153000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index active workflow rotation and eligible newsletter subscribers';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE marketing_workflows ADD INDEX idx_mkt_workflow_rotation (enabled, id)');
        $this->addSql('ALTER TABLE newsletter_subscriptions ADD INDEX idx_mkt_subscriber_eligibility (status, locale, confirmed_at, id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE newsletter_subscriptions DROP INDEX idx_mkt_subscriber_eligibility');
        $this->addSql('ALTER TABLE marketing_workflows DROP INDEX idx_mkt_workflow_rotation');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
