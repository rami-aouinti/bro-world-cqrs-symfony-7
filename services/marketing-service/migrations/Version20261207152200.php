<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207152200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persist workflow scheduler rotation independently of editorial versions';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE marketing_workflow_scheduler (id TINYINT UNSIGNED NOT NULL PRIMARY KEY, last_workflow_id CHAR(36) DEFAULT NULL, updated_at DATETIME(6) NOT NULL) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
        $this->addSql("INSERT INTO marketing_workflow_scheduler (id, last_workflow_id, updated_at) VALUES (1, NULL, UTC_TIMESTAMP(6))");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Scheduler state must not be discarded by automated rollback.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
