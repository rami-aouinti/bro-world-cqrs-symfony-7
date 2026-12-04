<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204204000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE procurement_receipts (id CHAR(36) PRIMARY KEY, order_id CHAR(36) NOT NULL, request_hash CHAR(64) NOT NULL, created_at DATETIME NOT NULL, INDEX receipt_order(order_id)) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE procurement_receipt_lines (receipt_id CHAR(36) NOT NULL, order_id CHAR(36) NOT NULL, product_id CHAR(36) NOT NULL, quantity INT NOT NULL, PRIMARY KEY(receipt_id,product_id), INDEX receipt_product(order_id,product_id)) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE procurement_receipt_outbox (receipt_id CHAR(36) PRIMARY KEY, order_id CHAR(36) NOT NULL, payload JSON NOT NULL, published_at DATETIME DEFAULT NULL, INDEX pending(published_at)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { foreach (['procurement_receipt_outbox','procurement_receipt_lines','procurement_receipts'] as $table) $this->addSql('DROP TABLE '.$table); }
    public function isTransactional(): bool { return false; }
}
