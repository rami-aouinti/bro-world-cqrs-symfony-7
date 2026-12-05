<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205213000 extends AbstractMigration
{
    public function getDescription(): string {return 'Gift card checkout reservations and terminal state tracking';}
    public function up(Schema $schema): void {
        $this->addSql("CREATE TABLE gift_card_reservations (order_id CHAR(36) NOT NULL PRIMARY KEY, card_id CHAR(36) NOT NULL, owner_hash CHAR(64) NOT NULL, requested_cents INT UNSIGNED NOT NULL, reserved_cents INT UNSIGNED NOT NULL, currency CHAR(3) NOT NULL, status VARCHAR(16) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX idx_gift_reservation_card (card_id,status), CONSTRAINT fk_gift_reservation_card FOREIGN KEY (card_id) REFERENCES gift_cards(id)) DEFAULT CHARACTER SET utf8mb4 ENGINE=InnoDB");
    }
    public function down(Schema $schema): void {$this->throwIrreversibleMigrationException('Releasing outstanding monetary reservations requires explicit reconciliation');}
    public function isTransactional(): bool {return false;}
}
