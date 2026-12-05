<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205230000 extends AbstractMigration
{
    public function getDescription():string{return 'Persist multiple gift card allocations without changing existing single-card reservations';}
    public function up(Schema $schema):void{
        $this->addSql("CREATE TABLE multi_gift_reservations (order_id CHAR(36) NOT NULL PRIMARY KEY, owner_hash CHAR(64) NOT NULL, request_hash CHAR(64) NOT NULL, requested_cents INT UNSIGNED NOT NULL, reserved_cents INT UNSIGNED NOT NULL, currency CHAR(3) NOT NULL, status VARCHAR(16) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
        $this->addSql("CREATE TABLE multi_gift_reservation_lines (order_id CHAR(36) NOT NULL, card_id CHAR(36) NOT NULL, cents INT UNSIGNED NOT NULL, PRIMARY KEY(order_id,card_id), CONSTRAINT fk_multi_gift_header FOREIGN KEY(order_id) REFERENCES multi_gift_reservations(order_id), CONSTRAINT fk_multi_gift_card FOREIGN KEY(card_id) REFERENCES gift_cards(id)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
        $this->addSql("CREATE TABLE multi_gift_refund_lines (operation_id CHAR(36) NOT NULL, order_id CHAR(36) NOT NULL, card_id CHAR(36) NOT NULL, cents INT UNSIGNED NOT NULL, PRIMARY KEY(operation_id,card_id), INDEX idx_multi_gift_refund_order(order_id,card_id), CONSTRAINT fk_multi_gift_refund_line FOREIGN KEY(order_id,card_id) REFERENCES multi_gift_reservation_lines(order_id,card_id)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
    }
    public function down(Schema $schema):void{$this->throwIrreversibleMigrationException('Monetary reservation records must be retained');}
    public function isTransactional():bool{return false;}
}
