<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202212000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE return_requests
            ADD inspected_at DATETIME(6) DEFAULT NULL,
            ADD inspection_actor VARCHAR(255) DEFAULT NULL,
            ADD inspection_hash CHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE return_lines
            ADD received_quantity INT UNSIGNED DEFAULT NULL,
            ADD accepted_quantity INT UNSIGNED DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Rolling back would erase recorded return inspections.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
