<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202200000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE billing_invoice_sequence (
            id TINYINT PRIMARY KEY, next_number BIGINT NOT NULL
        ) ENGINE=InnoDB');
        $this->addSql('INSERT INTO billing_invoice_sequence (id, next_number) VALUES (1, 1)');
        $this->addSql('CREATE TABLE billing_invoices (
            id CHAR(36) PRIMARY KEY,
            number VARCHAR(32) NOT NULL UNIQUE,
            sequence_number BIGINT NOT NULL UNIQUE,
            fingerprint CHAR(64) NOT NULL,
            owner_hash CHAR(64) NOT NULL,
            issued_at DATETIME(6) NOT NULL,
            snapshot JSON NOT NULL,
            INDEX billing_owner_sequence (owner_hash, sequence_number)
        ) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE billing_invoice_outbox (
            invoice_id CHAR(36) NOT NULL,
            event_type VARCHAR(80) NOT NULL,
            occurred_at DATETIME(6) NOT NULL,
            payload JSON NOT NULL,
            published_at DATETIME(6) DEFAULT NULL,
            PRIMARY KEY (invoice_id, event_type),
            FOREIGN KEY (invoice_id) REFERENCES billing_invoices (id)
        ) ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Issued invoices must be preserved.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
