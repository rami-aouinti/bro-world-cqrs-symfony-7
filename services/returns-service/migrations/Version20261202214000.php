<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202214000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE return_refund_allocations
            ADD confirmed_at DATETIME(6) DEFAULT NULL,
            ADD payment_version BIGINT UNSIGNED DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Rolling back would erase refund confirmations.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
