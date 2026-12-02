<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202220000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE shop_orders ADD recovery_stage VARCHAR(32) DEFAULT NULL, ADD recovery_attempts INT NOT NULL DEFAULT 0, ADD recovery_after DATETIME DEFAULT NULL, ADD INDEX checkout_recovery (recovery_after, status, created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE shop_orders DROP INDEX checkout_recovery, DROP recovery_stage, DROP recovery_attempts, DROP recovery_after');
    }

    public function isTransactional(): bool { return false; }
}
