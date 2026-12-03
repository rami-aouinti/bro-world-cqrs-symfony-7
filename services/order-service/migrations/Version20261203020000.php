<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261203020000 extends AbstractMigration
{
    public function getDescription(): string { return 'Administrative listing indexes'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE shop_orders ADD INDEX idx_admin_orders_date (created_at,id), ADD INDEX idx_admin_orders_status_date (status,created_at,id), ADD INDEX idx_admin_orders_currency_amount (currency,cents,id), ADD INDEX idx_admin_orders_currency_date (currency,created_at,id)');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE shop_orders DROP INDEX idx_admin_orders_date, DROP INDEX idx_admin_orders_status_date, DROP INDEX idx_admin_orders_currency_amount, DROP INDEX idx_admin_orders_currency_date');
    }
    public function isTransactional(): bool { return false; }
}
