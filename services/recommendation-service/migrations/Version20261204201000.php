<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204201000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE enterprise_inbox (event_id CHAR(36) PRIMARY KEY, fingerprint CHAR(64) NOT NULL, received_at DATETIME NOT NULL) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE recommendation_copurchase (product_id CHAR(36) NOT NULL, related_product_id CHAR(36) NOT NULL, paid_orders BIGINT UNSIGNED NOT NULL, PRIMARY KEY(product_id,related_product_id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE recommendation_copurchase');
        $this->addSql('DROP TABLE enterprise_inbox');
    }
    public function isTransactional(): bool { return false; }
}
