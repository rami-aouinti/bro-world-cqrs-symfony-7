<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add durable payment decision outbox and payment lookup indexes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE payment_outbox (event_id CHAR(36) PRIMARY KEY, order_id CHAR(36) NOT NULL, event_type VARCHAR(80) NOT NULL, payload JSON NOT NULL, created_at DATETIME NOT NULL, published_at DATETIME DEFAULT NULL, INDEX payment_outbox_pending (published_at, created_at), INDEX payment_outbox_order (order_id)) ENGINE=InnoDB');
        $this->addSql('CREATE INDEX shop_payments_created ON shop_payments (created_at, order_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX shop_payments_created ON shop_payments');
        $this->addSql('DROP TABLE payment_outbox');
    }

    public function isTransactional(): bool { return false; }
}
