<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201050000 extends AbstractMigration
{
    public function up(Schema $schema): void { $this->addSql('CREATE TABLE catalog_suppliers (id CHAR(36) NOT NULL PRIMARY KEY, name VARCHAR(160) NOT NULL, email VARCHAR(254) DEFAULT NULL, phone VARCHAR(60) DEFAULT NULL, INDEX supplier_name (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE catalog_suppliers'); }
    public function isTransactional(): bool { return false; }
}
