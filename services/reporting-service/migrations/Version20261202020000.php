<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202020000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE reporting_payment_capture
            ADD COLUMN status VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'captured'");
        $this->addSql('ALTER TABLE reporting_daily_capture
            ADD COLUMN refunded_minor DECIMAL(30, 0) NOT NULL DEFAULT 0,
            ADD COLUMN refund_count BIGINT UNSIGNED NOT NULL DEFAULT 0');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Removing refund reporting would lose retained refund facts.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
