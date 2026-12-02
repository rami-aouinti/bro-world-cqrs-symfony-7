<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202160000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE shipments (
            id CHAR(36) NOT NULL, order_id CHAR(36) NOT NULL, status VARCHAR(24) DEFAULT NULL,
            carrier VARCHAR(80) DEFAULT NULL, tracking_number VARCHAR(120) DEFAULT NULL,
            shipping_address JSON DEFAULT NULL, shipped_at DATETIME(6) DEFAULT NULL,
            delivered_at DATETIME(6) DEFAULT NULL, created_at DATETIME(6) NOT NULL,
            updated_at DATETIME(6) NOT NULL, PRIMARY KEY(id),
            UNIQUE INDEX uniq_shipments_order(order_id), INDEX idx_shipments_status_updated(status, updated_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->addSql("CREATE TABLE shipment_events (
            id CHAR(36) NOT NULL, order_id CHAR(36) NOT NULL, source VARCHAR(24) NOT NULL,
            external_event_id VARCHAR(160) NOT NULL, event_type VARCHAR(80) NOT NULL,
            occurred_at DATETIME(6) NOT NULL, received_at DATETIME(6) NOT NULL,
            payload_hash CHAR(64) NOT NULL, payload JSON NOT NULL,
            processing_status VARCHAR(16) NOT NULL DEFAULT 'pending', processing_error VARCHAR(255) DEFAULT NULL,
            processed_at DATETIME(6) DEFAULT NULL, PRIMARY KEY(id),
            UNIQUE INDEX uniq_shipment_external_event(source, external_event_id),
            INDEX idx_shipment_events_order(order_id, occurred_at),
            INDEX idx_shipment_events_pending(processing_status, received_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->addSql("CREATE TABLE shipment_outbox (
            event_id CHAR(36) NOT NULL, created_at DATETIME(6) NOT NULL,
            published_at DATETIME(6) DEFAULT NULL, attempts INT UNSIGNED NOT NULL DEFAULT 0,
            last_error VARCHAR(255) DEFAULT NULL, PRIMARY KEY(event_id),
            INDEX idx_shipment_outbox_pending(published_at, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Shipment events are audit records and must not be discarded'); }
    public function isTransactional(): bool { return false; }
}
