<?php
declare(strict_types=1);

namespace App\Notification\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207234000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persistent SMS multipart acceptance and segment outcomes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE sms_delivery_segments (notification_id CHAR(36) NOT NULL, attempt INT UNSIGNED NOT NULL, provider VARCHAR(16) NOT NULL, provider_reference VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, status VARCHAR(24) NOT NULL DEFAULT 'accepted', created_at DATETIME(6) NOT NULL, updated_at DATETIME(6) NOT NULL, PRIMARY KEY(provider,provider_reference), INDEX segment_attempt(notification_id,attempt), CONSTRAINT sms_segment_attempt_fk FOREIGN KEY(notification_id,attempt) REFERENCES sms_delivery_attempts(notification_id,attempt)) ENGINE=InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('SMS segment audit must not be discarded');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
