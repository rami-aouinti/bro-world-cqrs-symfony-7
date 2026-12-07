<?php
declare(strict_types=1);

namespace App\Notification\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207233000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persistent idempotent normalized SMS delivery receipts';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE sms_delivery_receipts (provider VARCHAR(16) NOT NULL, provider_reference VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, status VARCHAR(24) NOT NULL, received_at DATETIME(6) NOT NULL, PRIMARY KEY(provider,provider_reference,status), INDEX receipt_received(received_at)) ENGINE=InnoDB");
        $this->addSql("ALTER TABLE sms_delivery_attempts MODIFY provider_reference VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Delivery receipt audit must be retained');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
