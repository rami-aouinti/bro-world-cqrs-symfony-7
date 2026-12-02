<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202220000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE billing_invoice_outbox
            ADD retry_after DATETIME(6) DEFAULT NULL,
            ADD INDEX billing_outbox_pending (published_at, occurred_at, invoice_id, event_type)');
        $this->addSql(<<<'SQL'
            INSERT INTO billing_invoice_outbox (invoice_id, event_type, occurred_at, payload)
            SELECT i.id, 'billing.invoice.document_ready.v1', d.ready_at,
                   JSON_OBJECT('order_id', i.id, 'invoice_number', i.number,
                               'ready_at', DATE_FORMAT(d.ready_at, '%Y-%m-%dT%H:%i:%s.%fZ'))
            FROM billing_invoice_documents d
            JOIN billing_invoices i ON i.id = d.invoice_id
            WHERE d.sha256 IS NOT NULL AND d.ready_at IS NOT NULL
            ON DUPLICATE KEY UPDATE event_type = billing_invoice_outbox.event_type
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Billing integration events must be preserved.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
