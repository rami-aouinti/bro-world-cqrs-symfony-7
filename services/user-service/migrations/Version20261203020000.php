<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261203020000 extends AbstractMigration
{
    public function getDescription(): string { return 'Administrative listing indexes'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user_profiles ADD INDEX idx_admin_profiles_name (display_name,id), ADD INDEX idx_admin_profiles_email (email,id)');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user_profiles DROP INDEX idx_admin_profiles_name, DROP INDEX idx_admin_profiles_email');
    }
    public function isTransactional(): bool { return false; }
}
