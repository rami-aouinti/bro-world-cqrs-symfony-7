<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205211000 extends AbstractMigration
{
    public function getDescription(): string {return 'Digital gift card purchase intents';}
    public function up(Schema $schema): void {
        $this->addSql("CREATE TABLE gift_card_purchases (id CHAR(36) NOT NULL PRIMARY KEY, owner_hash CHAR(64) NOT NULL, request_hash CHAR(64) NOT NULL, amount_cents INT UNSIGNED NOT NULL, currency CHAR(3) NOT NULL, configuration JSON NOT NULL, status VARCHAR(24) NOT NULL, created_at DATETIME NOT NULL, INDEX idx_gift_purchase_owner (owner_hash,created_at)) DEFAULT CHARACTER SET utf8mb4 ENGINE=InnoDB");
    }
    public function down(Schema $schema): void {$this->addSql('DROP TABLE gift_card_purchases');}
    public function isTransactional(): bool {return false;}
}
