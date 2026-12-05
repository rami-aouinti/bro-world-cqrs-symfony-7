<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205224000 extends AbstractMigration
{
    public function getDescription():string{return 'Persist mixed refund operation allocations and provider evidence';}
    public function up(Schema $schema):void{
        $this->addSql("CREATE TABLE order_mixed_refunds (operation_id CHAR(36) NOT NULL PRIMARY KEY, order_id CHAR(36) NOT NULL, requested_cents INT UNSIGNED NOT NULL, external_cents INT UNSIGNED NOT NULL, gift_cents INT UNSIGNED NOT NULL, currency CHAR(3) NOT NULL, provider VARCHAR(16) NOT NULL, provider_reference VARCHAR(255) DEFAULT NULL, status VARCHAR(24) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE KEY uniq_mixed_refund_reference(provider,provider_reference), INDEX idx_mixed_refund_order(order_id,status), CONSTRAINT fk_mixed_refund_tender FOREIGN KEY(order_id) REFERENCES order_tender_allocations(order_id)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
    }
    public function down(Schema $schema):void{$this->throwIrreversibleMigrationException('Financial audit records must be retained');}
    public function isTransactional():bool{return false;}
}
