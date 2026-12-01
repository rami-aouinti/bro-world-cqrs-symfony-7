<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201030000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE user_profiles (id CHAR(36) NOT NULL PRIMARY KEY, issuer VARCHAR(512) NOT NULL, subject VARCHAR(255) NOT NULL, email VARCHAR(254) DEFAULT NULL, display_name VARCHAR(160) NOT NULL, version INT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE user_profiles'); }
    public function isTransactional(): bool { return false; }
}
