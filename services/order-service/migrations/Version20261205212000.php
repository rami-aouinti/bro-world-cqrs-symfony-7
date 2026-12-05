<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205212000 extends AbstractMigration
{
    public function getDescription(): string {return 'Gift card payment session binding';}
    public function up(Schema $schema): void {
        $this->addSql("CREATE TABLE gift_card_payment_sessions (purchase_id CHAR(36) NOT NULL PRIMARY KEY, provider VARCHAR(16) NOT NULL, provider_reference VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, UNIQUE KEY uniq_gift_payment_reference (provider,provider_reference), CONSTRAINT fk_gift_payment_purchase FOREIGN KEY (purchase_id) REFERENCES gift_card_purchases(id)) DEFAULT CHARACTER SET utf8mb4 ENGINE=InnoDB");
    }
    public function down(Schema $schema): void {$this->addSql('DROP TABLE gift_card_payment_sessions');}
    public function isTransactional(): bool {return false;}
}
