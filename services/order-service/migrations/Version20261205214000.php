<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205214000 extends AbstractMigration
{
    public function getDescription(): string {return 'Track gift card provider reconciliation scheduling';}
    public function up(Schema $schema): void {
        $this->addSql('ALTER TABLE gift_card_payment_sessions ADD last_checked_at DATETIME DEFAULT NULL, ADD next_check_at DATETIME DEFAULT NULL, ADD check_failures INT UNSIGNED NOT NULL DEFAULT 0, ADD INDEX idx_gift_reconcile (provider,next_check_at)');
    }
    public function down(Schema $schema): void {
        $this->addSql('ALTER TABLE gift_card_payment_sessions DROP INDEX idx_gift_reconcile, DROP last_checked_at, DROP next_check_at, DROP check_failures');
    }
    public function isTransactional(): bool {return false;}
}
