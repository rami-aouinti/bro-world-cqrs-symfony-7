<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205210000 extends AbstractMigration
{
    public function getDescription(): string {return 'Gift card balance and idempotent operation ledger';}
    public function up(Schema $schema): void {
        $this->addSql("CREATE TABLE gift_cards (id CHAR(36) NOT NULL PRIMARY KEY, purchase_id CHAR(36) NOT NULL, owner_hash VARCHAR(128) NOT NULL, code_hash CHAR(64) NOT NULL, currency CHAR(3) NOT NULL, initial_cents INT UNSIGNED NOT NULL, balance_cents INT UNSIGNED NOT NULL, status VARCHAR(16) NOT NULL, design VARCHAR(24) NOT NULL, sender VARCHAR(80) NOT NULL, recipient VARCHAR(80) NOT NULL, message VARCHAR(240) NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME DEFAULT NULL, UNIQUE KEY uniq_gift_purchase (purchase_id), UNIQUE KEY uniq_gift_code (code_hash), INDEX idx_gift_owner (owner_hash)) DEFAULT CHARACTER SET utf8mb4 ENGINE=InnoDB");
        $this->addSql("CREATE TABLE gift_card_operations (id CHAR(36) NOT NULL PRIMARY KEY, card_id CHAR(36) NOT NULL, kind VARCHAR(16) NOT NULL, cents INT UNSIGNED NOT NULL, balance_after INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL, INDEX idx_gift_operations (card_id,created_at), CONSTRAINT fk_gift_operation_card FOREIGN KEY (card_id) REFERENCES gift_cards(id)) DEFAULT CHARACTER SET utf8mb4 ENGINE=InnoDB");
    }
    public function down(Schema $schema): void {
        $this->addSql('DROP TABLE gift_card_operations');
        $this->addSql('DROP TABLE gift_cards');
    }
    public function isTransactional(): bool {return false;}
}
