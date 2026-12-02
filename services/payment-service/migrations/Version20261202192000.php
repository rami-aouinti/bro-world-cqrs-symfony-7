<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202192000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE payment_sandbox_attempts(id CHAR(36) NOT NULL,owner_hash CHAR(64) NOT NULL,provider VARCHAR(16) NOT NULL,scenario VARCHAR(16) NOT NULL,status VARCHAR(16) NOT NULL,cents INT NOT NULL,currency CHAR(3) NOT NULL,provider_reference VARCHAR(255) DEFAULT NULL,checkout_url TEXT DEFAULT NULL,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,PRIMARY KEY(id),INDEX sandbox_owner_created(owner_hash,created_at)) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE payment_sandbox_events(id BIGINT AUTO_INCREMENT NOT NULL,attempt_id CHAR(36) NOT NULL,status VARCHAR(16) NOT NULL,occurred_at DATETIME NOT NULL,PRIMARY KEY(id),INDEX sandbox_attempt_events(attempt_id,id),CONSTRAINT fk_sandbox_attempt FOREIGN KEY(attempt_id) REFERENCES payment_sandbox_attempts(id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Sandbox audit must be retained'); }
    public function isTransactional(): bool { return false; }
}
