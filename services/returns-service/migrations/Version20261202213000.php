<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202213000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE return_refund_allocations (
            return_id CHAR(36) PRIMARY KEY,
            order_id CHAR(36) NOT NULL,
            pricing_hash CHAR(64) NOT NULL,
            cents BIGINT UNSIGNED NOT NULL,
            currency CHAR(3) NOT NULL,
            line_amounts JSON NOT NULL,
            allocated_at DATETIME(6) NOT NULL,
            INDEX refund_allocation_order (order_id),
            FOREIGN KEY (return_id) REFERENCES return_requests (id)
        ) ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Rolling back would erase refund allocations.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
