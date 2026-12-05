<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205060000 extends AbstractMigration
{
    public function up(Schema $schema): void {$this->addSql('CREATE TABLE integration_import_outbox (event_id CHAR(36) PRIMARY KEY, connection_id CHAR(36) NOT NULL, external_id CHAR(32) NOT NULL, payload JSON NOT NULL, created_at DATETIME NOT NULL, published_at DATETIME DEFAULT NULL, UNIQUE KEY external_identity(connection_id,external_id), INDEX pending(published_at,created_at)) ENGINE=InnoDB');}
    public function down(Schema $schema): void {$this->addSql('DROP TABLE integration_import_outbox');}
    public function isTransactional(): bool{return false;}
}
