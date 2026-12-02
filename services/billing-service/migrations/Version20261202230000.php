<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202230000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE billing_credit_sequence (
            id TINYINT PRIMARY KEY, next_number BIGINT NOT NULL
        ) ENGINE=InnoDB');
        $this->addSql('INSERT INTO billing_credit_sequence (id, next_number) VALUES (1, 1)');
        $this->addSql('CREATE TABLE billing_credit_notes (
            invoice_id CHAR(36) NOT NULL, id CHAR(36) NOT NULL,
            number VARCHAR(32) NOT NULL UNIQUE, issued_at DATETIME(6) NOT NULL,
            fingerprint CHAR(64) NOT NULL, snapshot JSON NOT NULL,
            PRIMARY KEY (invoice_id, id), FOREIGN KEY (invoice_id) REFERENCES billing_invoices (id)
        ) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE billing_credit_balances (
            invoice_id CHAR(36) NOT NULL, line_number SMALLINT NOT NULL, net_minor BIGINT NOT NULL,
            PRIMARY KEY (invoice_id, line_number), FOREIGN KEY (invoice_id) REFERENCES billing_invoices (id)
        ) ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Issued credit notes must be preserved.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
