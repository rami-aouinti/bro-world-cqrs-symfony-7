<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202140000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE shop_orders MODIFY shipped_at DATETIME(6) DEFAULT NULL, MODIFY delivered_at DATETIME(6) DEFAULT NULL');
        $this->addSql('ALTER TABLE order_shipment_history MODIFY created_at DATETIME(6) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE shop_orders MODIFY shipped_at DATETIME DEFAULT NULL, MODIFY delivered_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE order_shipment_history MODIFY created_at DATETIME NOT NULL');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
