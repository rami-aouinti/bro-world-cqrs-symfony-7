<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205221000 extends AbstractMigration
{
    public function getDescription(): string {return 'Order tender allocation and gift refund ledger';}
    public function up(Schema $schema): void {
        $this->addSql("CREATE TABLE order_tender_allocations (order_id CHAR(36) NOT NULL PRIMARY KEY,gross_cents INT UNSIGNED NOT NULL,gift_cents INT UNSIGNED NOT NULL,external_cents INT UNSIGNED NOT NULL,currency CHAR(3) NOT NULL,provider VARCHAR(16) DEFAULT NULL,status VARCHAR(16) NOT NULL,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,INDEX idx_tender_status (status,updated_at)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
        $this->addSql("INSERT INTO order_tender_allocations (order_id,gross_cents,gift_cents,external_cents,currency,provider,status,created_at,updated_at) SELECT r.order_id,o.cents,r.reserved_cents,0,o.currency,NULL,CASE WHEN r.status='confirmed' AND o.status='paid' THEN 'settled' WHEN r.status='released' AND o.status='cancelled' THEN 'released' ELSE 'pending' END,r.created_at,r.updated_at FROM gift_card_reservations r JOIN shop_orders o ON o.id=r.order_id WHERE r.reserved_cents=o.cents AND r.currency=o.currency");
        $this->addSql("CREATE TABLE order_gift_refunds (operation_id CHAR(36) NOT NULL PRIMARY KEY,order_id CHAR(36) NOT NULL,cents INT UNSIGNED NOT NULL,version INT UNSIGNED NOT NULL,created_at DATETIME NOT NULL,UNIQUE KEY uniq_gift_refund_version(order_id,version),INDEX idx_gift_refunds_order(order_id),CONSTRAINT fk_gift_refund_tender FOREIGN KEY(order_id) REFERENCES order_tender_allocations(order_id)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
    }
    public function down(Schema $schema): void {$this->throwIrreversibleMigrationException('Monetary tender history must be preserved');}
    public function isTransactional(): bool {return false;}
}
