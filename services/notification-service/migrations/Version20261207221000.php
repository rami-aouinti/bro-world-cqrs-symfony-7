<?php

declare(strict_types=1);

namespace App\Notification\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207221000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persist SMS delivery mode independently of redacted job payloads';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE notifications ADD delivery_mode VARCHAR(16) DEFAULT NULL');
        // All SMS jobs before this release were sandbox-only.
        $this->addSql("UPDATE notifications SET delivery_mode='sandbox' WHERE channel='sms' AND delivery_mode IS NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE notifications DROP delivery_mode');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
