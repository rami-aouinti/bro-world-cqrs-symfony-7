<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204223000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE recommendation_product_sales (product_id CHAR(36) NOT NULL PRIMARY KEY, units_sold BIGINT UNSIGNED NOT NULL, paid_orders BIGINT UNSIGNED NOT NULL, INDEX idx_sales_rank (units_sold, paid_orders, product_id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE recommendation_product_sales');
    }
    public function isTransactional(): bool { return false; }
}
