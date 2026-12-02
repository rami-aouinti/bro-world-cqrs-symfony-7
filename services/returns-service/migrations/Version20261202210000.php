<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202210000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE return_order_locks (order_id CHAR(36) PRIMARY KEY) ENGINE=InnoDB');
        $this->addSql(<<<'SQL'
            CREATE TABLE return_requests (
                id CHAR(36) PRIMARY KEY,
                order_id CHAR(36) NOT NULL,
                owner_hash CHAR(64) NOT NULL,
                status VARCHAR(16) NOT NULL,
                reason TEXT NOT NULL,
                requested_at DATETIME(6) NOT NULL,
                decided_at DATETIME(6) DEFAULT NULL,
                decision_actor VARCHAR(255) DEFAULT NULL,
                decision_reason TEXT DEFAULT NULL,
                request_hash CHAR(64) NOT NULL,
                INDEX return_order_status (order_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE return_lines (
                return_id CHAR(36) NOT NULL,
                order_line_id VARBINARY(191) NOT NULL,
                quantity INT UNSIGNED NOT NULL,
                PRIMARY KEY (return_id, order_line_id),
                FOREIGN KEY (return_id) REFERENCES return_requests (id)
            ) ENGINE=InnoDB
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE return_lines');
        $this->addSql('DROP TABLE return_requests');
        $this->addSql('DROP TABLE return_order_locks');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
