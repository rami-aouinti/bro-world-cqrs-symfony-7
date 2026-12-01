<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201002000 extends AbstractMigration
{
    public function getDescription(): string { return 'Catalog snapshots'; }
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE catalog_product_snapshots (product_id CHAR(36) NOT NULL PRIMARY KEY, playhead INT NOT NULL, state JSON NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE catalog_product_snapshots'); }
    public function isTransactional(): bool { return false; }
}
