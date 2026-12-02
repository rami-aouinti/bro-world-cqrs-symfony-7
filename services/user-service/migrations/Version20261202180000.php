<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202180000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE customer_wishlists (owner_id CHAR(36) NOT NULL PRIMARY KEY, product_ids JSON NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE customer_wishlists');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
