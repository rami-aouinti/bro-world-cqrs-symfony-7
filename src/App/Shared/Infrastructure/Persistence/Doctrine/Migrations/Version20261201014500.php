<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201014500 extends AbstractMigration
{
    public function getDescription(): string { return 'Catalog SKU and description projection'; }
    public function up(Schema $schema): void { $this->addSql('ALTER TABLE catalog_products ADD sku VARCHAR(64) DEFAULT NULL, ADD description TEXT DEFAULT NULL'); }
    public function down(Schema $schema): void { $this->addSql('ALTER TABLE catalog_products DROP sku, DROP description'); }
    public function isTransactional(): bool { return false; }
}
