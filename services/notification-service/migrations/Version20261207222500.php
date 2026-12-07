<?php
declare(strict_types=1);

namespace App\Notification\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207222500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persistent SMS consent and atomic quota reservation ledger';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE sms_consents (recipient_key CHAR(64) NOT NULL, purpose VARCHAR(32) NOT NULL, granted BOOLEAN NOT NULL, updated_at DATETIME(6) NOT NULL, PRIMARY KEY(recipient_key,purpose)) ENGINE=InnoDB");
        $this->addSql("CREATE TABLE sms_consent_events (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, recipient_key CHAR(64) NOT NULL, purpose VARCHAR(32) NOT NULL, granted BOOLEAN NOT NULL, actor_key CHAR(64) NOT NULL, occurred_at DATETIME(6) NOT NULL, INDEX consent_history(recipient_key,purpose,id)) ENGINE=InnoDB");
        $this->addSql("CREATE TABLE sms_quota_counters (period_kind VARCHAR(8) NOT NULL, period_start DATE NOT NULL, reserved_count BIGINT UNSIGNED NOT NULL DEFAULT 0, reserved_micros BIGINT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY(period_kind,period_start)) ENGINE=InnoDB");
        $this->addSql("CREATE TABLE sms_delivery_attempts (notification_id CHAR(36) NOT NULL, attempt INT UNSIGNED NOT NULL, provider VARCHAR(16) NOT NULL, status VARCHAR(24) NOT NULL, reserved_micros BIGINT UNSIGNED NOT NULL, created_at DATETIME(6) NOT NULL, updated_at DATETIME(6) NOT NULL, provider_reference VARCHAR(191) DEFAULT NULL, PRIMARY KEY(notification_id,attempt), UNIQUE KEY provider_reference_unique(provider,provider_reference), INDEX reconciliation(status,updated_at)) ENGINE=InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('SMS consent and financial audit history must not be discarded');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
