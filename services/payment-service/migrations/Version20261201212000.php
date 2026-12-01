<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201212000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE payment_events (order_id CHAR(36) NOT NULL, version INT NOT NULL, event_type VARCHAR(40) NOT NULL, amount BIGINT NOT NULL, occurred_at DATETIME NOT NULL, PRIMARY KEY(order_id,version)) ENGINE=InnoDB');
        $this->addSql("INSERT INTO payment_events(order_id,version,event_type,amount,occurred_at) SELECT order_id,1,status,0,created_at FROM shop_payments");
        $this->addSql('ALTER TABLE shop_payments ADD captured_cents BIGINT NOT NULL DEFAULT 0, ADD refunded_cents BIGINT NOT NULL DEFAULT 0, ADD version INT NOT NULL DEFAULT 1');
        $this->addSql('CREATE TABLE payment_operations (order_id CHAR(36) NOT NULL, operation_id CHAR(36) NOT NULL, action VARCHAR(24) NOT NULL, amount BIGINT NOT NULL, response JSON NOT NULL, PRIMARY KEY(order_id,operation_id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Payment lifecycle history must not be discarded');
    }
    public function isTransactional(): bool { return false; }
}
