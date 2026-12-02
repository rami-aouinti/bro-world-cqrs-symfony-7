<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202170000 extends AbstractMigration
{
    public function up(Schema $schema): void {
        $this->addSql("CREATE TABLE order_integration_outbox (
            event_id CHAR(36) NOT NULL,
            event_type VARCHAR(100) NOT NULL,
            payload JSON NOT NULL,
            created_at DATETIME(6) NOT NULL,
            published_at DATETIME(6) DEFAULT NULL,
            attempts INT UNSIGNED NOT NULL DEFAULT 0,
            last_error VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY(event_id),
            INDEX idx_order_integration_outbox_pending(published_at,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Published order integration events must not be discarded'); }
    public function isTransactional(): bool { return false; }
}
