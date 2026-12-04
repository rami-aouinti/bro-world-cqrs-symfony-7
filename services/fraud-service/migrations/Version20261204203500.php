<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204203500 extends AbstractMigration
{
    public function up(Schema $schema): void { $this->addSql('CREATE TABLE fraud_checkout_requests (order_id CHAR(36) PRIMARY KEY, request_hash CHAR(64) NOT NULL) ENGINE=InnoDB'); }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE fraud_checkout_requests'); }
    public function isTransactional(): bool { return false; }
}
