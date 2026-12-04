<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204204500 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE return_support_outbox (return_id CHAR(36) PRIMARY KEY, order_id CHAR(36) NOT NULL, owner_hash CHAR(64) NOT NULL, published_at DATETIME DEFAULT NULL, INDEX pending(published_at)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE return_support_outbox');
    }
    public function isTransactional(): bool { return false; }
}
