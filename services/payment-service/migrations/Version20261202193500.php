<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202193500 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE payment_sandbox_refunds(attempt_id CHAR(36) NOT NULL,operation_id CHAR(36) NOT NULL,cents INT NOT NULL,status VARCHAR(16) NOT NULL,provider_reference VARCHAR(255) DEFAULT NULL,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,PRIMARY KEY(attempt_id,operation_id),CONSTRAINT fk_sandbox_refund_attempt FOREIGN KEY(attempt_id) REFERENCES payment_sandbox_attempts(id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Refund journal must be retained'); }
    public function isTransactional(): bool { return false; }
}
