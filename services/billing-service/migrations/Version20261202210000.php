<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202210000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE billing_invoice_documents (
            invoice_id CHAR(36) PRIMARY KEY,
            attempted_at DATETIME(6) DEFAULT NULL,
            ready_at DATETIME(6) DEFAULT NULL,
            sha256 CHAR(64) DEFAULT NULL,
            INDEX billing_document_queue (sha256, attempted_at, invoice_id),
            FOREIGN KEY (invoice_id) REFERENCES billing_invoices (id)
        ) ENGINE=InnoDB');
        $this->addSql('INSERT INTO billing_invoice_documents (invoice_id) SELECT id FROM billing_invoices');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Invoice archive checksums must be preserved.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
