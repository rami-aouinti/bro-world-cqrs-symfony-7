<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202130000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE order_shipment_events (
            id CHAR(36) NOT NULL,
            order_id CHAR(36) NOT NULL,
            source VARCHAR(24) NOT NULL,
            external_event_id VARCHAR(160) DEFAULT NULL,
            event_type VARCHAR(48) NOT NULL,
            occurred_at DATETIME(6) NOT NULL,
            received_at DATETIME(6) NOT NULL,
            payload_hash CHAR(64) NOT NULL,
            payload JSON NOT NULL,
            processing_status VARCHAR(16) NOT NULL DEFAULT 'applied',
            processed_at DATETIME DEFAULT NULL,
            processing_error VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY(id),
            UNIQUE INDEX order_shipment_event_external(source, external_event_id),
            INDEX order_shipment_event_order(order_id, occurred_at, received_at),
            INDEX order_shipment_event_processing(processing_status, received_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Shipment event audit records must not be discarded');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
