<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261206010000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE catalog_promotion_audit (id CHAR(36) NOT NULL PRIMARY KEY, product_id CHAR(36) NOT NULL, promotion_id CHAR(36) NOT NULL, action VARCHAR(16) NOT NULL, actor_hash CHAR(64) DEFAULT NULL, before_rule JSON DEFAULT NULL, after_rule JSON NOT NULL, before_cents BIGINT NOT NULL, after_cents BIGINT NOT NULL, currency CHAR(3) NOT NULL, recorded_at DATETIME NOT NULL, INDEX idx_promotion_audit_product (product_id,recorded_at,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE catalog_promotion_audit'); }
    public function isTransactional(): bool { return false; }
}
