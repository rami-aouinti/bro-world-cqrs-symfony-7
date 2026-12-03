<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203010000 extends AbstractMigration
{
    public function getDescription(): string { return 'Composite indexes for paginated administrative catalog queries'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE catalog_products ADD INDEX idx_catalog_name_id (name, id), ADD INDEX idx_catalog_status_name_id (status, name, id), ADD INDEX idx_catalog_currency_name_id (currency, name, id), ADD INDEX idx_catalog_currency_price_id (currency, cents, id), ADD INDEX idx_catalog_status_currency_price_id (status, currency, cents, id)');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE catalog_products DROP INDEX idx_catalog_name_id, DROP INDEX idx_catalog_status_name_id, DROP INDEX idx_catalog_currency_name_id, DROP INDEX idx_catalog_currency_price_id, DROP INDEX idx_catalog_status_currency_price_id');
    }
    public function isTransactional(): bool { return false; }
}
