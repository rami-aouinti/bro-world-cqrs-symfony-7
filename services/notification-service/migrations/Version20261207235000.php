<?php
declare(strict_types=1);

namespace App\Notification\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207235000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persistent deduplicated SMS callback inbox';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE sms_webhook_inbox (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, provider VARCHAR(16) NOT NULL, provider_reference VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, outcome VARCHAR(24) NOT NULL, state VARCHAR(16) NOT NULL DEFAULT 'pending', received_at DATETIME(6) NOT NULL, next_attempt_at DATETIME(6) NOT NULL, processed_at DATETIME(6) DEFAULT NULL, UNIQUE KEY webhook_dedup(provider,provider_reference,outcome), INDEX webhook_pending(state,next_attempt_at,id)) ENGINE=InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('SMS callback audit must not be discarded');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
