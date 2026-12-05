<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205215000 extends AbstractMigration
{
    public function getDescription(): string {return 'Store verified Stripe gift card session notifications';}
    public function up(Schema $schema): void {
        $this->addSql("CREATE TABLE gift_card_stripe_inbox (event_id VARCHAR(128) NOT NULL PRIMARY KEY, event_type VARCHAR(80) NOT NULL, session_reference VARCHAR(255) NOT NULL, received_at DATETIME NOT NULL, INDEX idx_gift_stripe_session (session_reference)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
    }
    public function down(Schema $schema): void {$this->addSql('DROP TABLE gift_card_stripe_inbox');}
    public function isTransactional(): bool {return false;}
}
