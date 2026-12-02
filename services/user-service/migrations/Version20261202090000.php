<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202090000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE customer_account_details (owner_id CHAR(36) NOT NULL PRIMARY KEY, phone VARCHAR(40) NOT NULL, avatar MEDIUMTEXT DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->addSql('CREATE TABLE customer_account_entries (owner_id CHAR(36) NOT NULL, kind VARCHAR(12) NOT NULL, id CHAR(36) NOT NULL, details JSON NOT NULL, PRIMARY KEY (owner_id, kind, id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE customer_account_entries');
        $this->addSql('DROP TABLE customer_account_details');
    }

    public function isTransactional(): bool { return false; }
}
