<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204204500 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE enterprise_inbox (event_id CHAR(36) PRIMARY KEY, fingerprint CHAR(64) NOT NULL, received_at DATETIME NOT NULL) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE procurement_stock_signal (product_id CHAR(36) PRIMARY KEY, version INT NOT NULL, available INT NOT NULL, closed TINYINT NOT NULL, updated_at DATETIME NOT NULL) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE procurement_reorder_policy (product_id CHAR(36) PRIMARY KEY, threshold_qty INT NOT NULL, target_qty INT NOT NULL) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE procurement_reorder_policy');
        $this->addSql('DROP TABLE procurement_stock_signal');
        $this->addSql('DROP TABLE enterprise_inbox');
    }
    public function isTransactional(): bool { return false; }
}
