<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202180000 extends AbstractMigration
{
    public function up(Schema $schema):void {
        $this->addSql("CREATE TABLE order_shipment_projection_inbox (
            event_id CHAR(36) NOT NULL,
            payload_hash CHAR(64) NOT NULL,
            processed_at DATETIME(6) NOT NULL,
            PRIMARY KEY(event_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    public function down(Schema $schema):void { $this->throwIrreversibleMigrationException('Shipment projection deduplication records must be retained'); }
    public function isTransactional():bool { return false; }
}
