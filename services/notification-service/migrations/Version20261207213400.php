<?php

declare(strict_types=1);

namespace App\Notification\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207213400 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE notification_events ADD failure_category VARCHAR(32) DEFAULT NULL, ADD attempt INT DEFAULT NULL, ADD duration_ms INT UNSIGNED DEFAULT NULL, ADD INDEX notification_event_period (occurred_at, event_type, failure_category)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE notification_events DROP INDEX notification_event_period, DROP failure_category, DROP attempt, DROP duration_ms');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
