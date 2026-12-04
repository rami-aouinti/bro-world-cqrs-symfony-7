<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204204500 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE inventory_availability_outbox (id BIGINT AUTO_INCREMENT PRIMARY KEY, product_id CHAR(36) NOT NULL, version INT NOT NULL, available INT NOT NULL, closed TINYINT NOT NULL, published_at DATETIME DEFAULT NULL, UNIQUE KEY product_version(product_id,version), INDEX pending(published_at,id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE inventory_availability_outbox');
    }
    public function isTransactional(): bool { return false; }
}
