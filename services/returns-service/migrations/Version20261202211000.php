<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202211000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE return_requests
            ADD INDEX return_admin_queue (requested_at, id),
            ADD INDEX return_admin_status_queue (status, requested_at, id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE return_requests DROP INDEX return_admin_queue, DROP INDEX return_admin_status_queue');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
