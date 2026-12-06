<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261206011000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE catalog_effective_price_observations (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id CHAR(36) NOT NULL, base_cents BIGINT NOT NULL, effective_cents BIGINT NOT NULL, currency CHAR(3) NOT NULL, promotion_id CHAR(36) DEFAULT NULL, observed_at DATETIME(6) NOT NULL, INDEX idx_effective_price_product (product_id,id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE catalog_effective_price_observations'); }
    public function isTransactional(): bool { return false; }
}
