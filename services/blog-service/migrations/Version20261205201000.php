<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205201000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE cms_publication_schedule (page_id CHAR(36) PRIMARY KEY, version INT NOT NULL, publish_at DATETIME NOT NULL, actor VARCHAR(255) NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'pending', INDEX cms_schedule_due(status,publish_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE cms_publication_schedule'); }
    public function isTransactional(): bool { return false; }
}
