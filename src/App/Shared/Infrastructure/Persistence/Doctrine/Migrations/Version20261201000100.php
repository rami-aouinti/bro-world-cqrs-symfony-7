<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201000100 extends AbstractMigration
{
    public function getDescription(): string { return 'Catalog asynchronous product read model'; }
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE catalog_products (id CHAR(36) NOT NULL PRIMARY KEY, name VARCHAR(255) NOT NULL, cents BIGINT NOT NULL, currency CHAR(3) NOT NULL, status VARCHAR(16) NOT NULL, version INT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE catalog_products'); }
    public function isTransactional(): bool { return false; }
}
