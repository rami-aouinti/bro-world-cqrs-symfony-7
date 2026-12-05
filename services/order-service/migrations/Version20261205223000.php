<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205223000 extends AbstractMigration
{
    public function getDescription(): string {return 'Schedule recovery of bound mixed payment sessions';}
    public function up(Schema $schema): void {
        $this->addSql('ALTER TABLE order_external_payment_sessions ADD next_check_at DATETIME DEFAULT NULL, ADD check_failures INT UNSIGNED NOT NULL DEFAULT 0, ADD INDEX idx_external_recovery (next_check_at,status)');
    }
    public function down(Schema $schema): void {$this->addSql('ALTER TABLE order_external_payment_sessions DROP INDEX idx_external_recovery, DROP next_check_at, DROP check_failures');}
    public function isTransactional(): bool {return false;}
}
