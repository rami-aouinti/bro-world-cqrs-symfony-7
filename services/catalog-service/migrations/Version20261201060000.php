<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201060000 extends AbstractMigration
{
    public function up(Schema $schema): void { $this->addSql('CREATE TABLE catalog_feed_products (product_id CHAR(36) NOT NULL PRIMARY KEY, source VARCHAR(32) NOT NULL, external_id VARCHAR(64) NOT NULL, payload JSON NOT NULL, payload_hash CHAR(64) NOT NULL, imported_at DATETIME NOT NULL, UNIQUE KEY feed_external (source,external_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE catalog_feed_products'); }
    public function isTransactional(): bool { return false; }
}
