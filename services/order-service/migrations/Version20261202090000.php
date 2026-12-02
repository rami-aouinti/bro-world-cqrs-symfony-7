<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202090000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE order_status_history (
            id BIGINT AUTO_INCREMENT NOT NULL,
            order_id CHAR(36) NOT NULL,
            from_status VARCHAR(32) DEFAULT NULL,
            to_status VARCHAR(32) NOT NULL,
            actor_type VARCHAR(16) NOT NULL,
            actor_id VARCHAR(128) DEFAULT NULL,
            reason VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY(id),
            INDEX order_status_history_order(order_id,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE order_status_history');
    }
    public function isTransactional(): bool { return false; }
}
