<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203000000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE billing_invoice_outbox
            ADD COLUMN event_key CHAR(36) NOT NULL DEFAULT '',
            DROP PRIMARY KEY,
            ADD PRIMARY KEY (invoice_id, event_type, event_key)");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Multiple credit events can share one invoice.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
