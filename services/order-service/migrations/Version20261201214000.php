<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201214000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE order_payment_inbox(event_id CHAR(36) PRIMARY KEY,order_id CHAR(36) NOT NULL,aggregate_version INT NOT NULL,payload JSON NOT NULL,received_at DATETIME NOT NULL,INDEX order_payment_history(order_id,aggregate_version)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Payment audit history must not be discarded'); }
    public function isTransactional(): bool { return false; }
}
