<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207154800 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Durable purchase journey inbox; no automated dispatch';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE marketing_journey_purchase_inbox (order_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY, payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, paid_at DATETIME(6) NOT NULL, received_at DATETIME(6) NOT NULL, INDEX idx_journey_received (received_at)) ENGINE=InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Dropping the inbox would remove purchase deduplication evidence.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
