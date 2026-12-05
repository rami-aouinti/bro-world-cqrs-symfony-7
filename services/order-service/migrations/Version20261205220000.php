<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205220000 extends AbstractMigration
{
    public function getDescription(): string {return 'Persist immutable gift card payment provider selection';}
    public function up(Schema $schema): void {
        $this->addSql('ALTER TABLE gift_card_purchases ADD payment_provider VARCHAR(16) DEFAULT NULL');
        $this->addSql('UPDATE gift_card_purchases p JOIN gift_card_payment_sessions s ON s.purchase_id=p.id SET p.payment_provider=s.provider');
    }
    public function down(Schema $schema): void {$this->throwIrreversibleMigrationException('Provider selection must be preserved for payment reconciliation');}
    public function isTransactional(): bool {return false;}
}
