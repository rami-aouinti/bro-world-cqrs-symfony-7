<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205060000 extends AbstractMigration
{
    public function up(Schema $schema): void {$this->addSql('CREATE TABLE catalog_external_products (connection_id CHAR(36) NOT NULL, external_id CHAR(32) NOT NULL, product_id CHAR(36) NOT NULL, event_id CHAR(36) NOT NULL, fingerprint CHAR(64) NOT NULL, sku VARCHAR(64) NOT NULL, PRIMARY KEY(connection_id,external_id), UNIQUE KEY product_id(product_id), UNIQUE KEY event_id(event_id), UNIQUE KEY imported_sku(sku)) ENGINE=InnoDB');}
    public function down(Schema $schema): void {$this->addSql('DROP TABLE catalog_external_products');}
    public function isTransactional(): bool{return false;}
}
