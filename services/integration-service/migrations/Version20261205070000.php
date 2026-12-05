<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205070000 extends AbstractMigration
{
    public function up(Schema $schema): void {$this->addSql('ALTER TABLE integration_import_outbox ADD result_status VARCHAR(16) DEFAULT NULL, ADD product_id CHAR(36) DEFAULT NULL, ADD rejection_reason VARCHAR(64) DEFAULT NULL, ADD confirmed_at DATETIME DEFAULT NULL');}
    public function down(Schema $schema): void {$this->addSql('ALTER TABLE integration_import_outbox DROP result_status, DROP product_id, DROP rejection_reason, DROP confirmed_at');}
    public function isTransactional(): bool{return false;}
}
