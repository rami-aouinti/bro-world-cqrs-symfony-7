<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204203000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE loyalty_order_points (order_id CHAR(36) PRIMARY KEY, owner_hash CHAR(64) DEFAULT NULL, currency CHAR(3) DEFAULT NULL, points BIGINT UNSIGNED NOT NULL, INDEX owner_points(owner_hash)) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE loyalty_points_ledger (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id CHAR(36) NOT NULL, owner_hash CHAR(64) NOT NULL, delta BIGINT NOT NULL, points_after BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL, INDEX owner_ledger(owner_hash,id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE loyalty_points_ledger');
        $this->addSql('DROP TABLE loyalty_order_points');
    }
    public function isTransactional(): bool { return false; }
}
