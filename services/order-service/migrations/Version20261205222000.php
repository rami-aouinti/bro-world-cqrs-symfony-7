<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205222000 extends AbstractMigration
{
    public function getDescription(): string {return 'Persist real order payment session bindings';}
    public function up(Schema $schema): void {
        $this->addSql("CREATE TABLE order_external_payment_sessions (order_id CHAR(36) NOT NULL PRIMARY KEY,provider VARCHAR(16) NOT NULL,provider_reference VARCHAR(255) DEFAULT NULL,created_at DATETIME NOT NULL,verified_at DATETIME DEFAULT NULL,status VARCHAR(16) NOT NULL, UNIQUE KEY uniq_external_payment(provider,provider_reference),CONSTRAINT fk_external_tender FOREIGN KEY(order_id) REFERENCES order_tender_allocations(order_id)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
    }
    public function down(Schema $schema): void {$this->throwIrreversibleMigrationException('External payment references must be retained');}
    public function isTransactional(): bool {return false;}
}
