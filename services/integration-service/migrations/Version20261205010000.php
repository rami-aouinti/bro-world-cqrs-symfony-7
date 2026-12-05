<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205010000 extends AbstractMigration
{
    public function up(Schema $schema): void { $this->addSql('ALTER TABLE integration_connections ADD credentials_ciphertext TEXT DEFAULT NULL'); }
    public function down(Schema $schema): void { $this->addSql('ALTER TABLE integration_connections DROP credentials_ciphertext'); }
    public function isTransactional(): bool { return false; }
}
