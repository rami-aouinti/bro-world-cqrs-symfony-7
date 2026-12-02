<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202010000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE reporting_payment_capture (
            event_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            order_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            aggregate_version BIGINT UNSIGNED NOT NULL,
            amount_minor BIGINT UNSIGNED NOT NULL,
            currency CHAR(3) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            occurred_at DATETIME NOT NULL,
            received_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
            PRIMARY KEY (event_id),
            UNIQUE KEY reporting_capture_order_version (order_id, aggregate_version),
            KEY reporting_capture_received_at (received_at)
        ) ENGINE=InnoDB');

        $this->addSql('CREATE TABLE reporting_daily_capture (
            day_utc DATE NOT NULL,
            currency CHAR(3) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            amount_minor DECIMAL(30, 0) NOT NULL,
            capture_count BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (day_utc, currency)
        ) ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE reporting_daily_capture');
        $this->addSql('DROP TABLE reporting_payment_capture');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
