<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204202000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE enterprise_inbox (event_id CHAR(36) PRIMARY KEY, fingerprint CHAR(64) NOT NULL, received_at DATETIME NOT NULL) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE loyalty_payment_movements (event_id CHAR(36) PRIMARY KEY, order_id CHAR(36) NOT NULL, aggregate_version INT NOT NULL, status VARCHAR(32) NOT NULL, amount_minor BIGINT UNSIGNED NOT NULL, currency CHAR(3) NOT NULL, occurred_at DATETIME NOT NULL, INDEX order_currency(order_id,currency)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE loyalty_payment_movements');
        $this->addSql('DROP TABLE enterprise_inbox');
    }
    public function isTransactional(): bool { return false; }
}
