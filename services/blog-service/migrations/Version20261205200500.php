<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205200500 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE blog_pages ADD seo_title VARCHAR(180) NOT NULL DEFAULT '', ADD seo_description VARCHAR(320) NOT NULL DEFAULT '', ADD seo_noindex TINYINT(1) NOT NULL DEFAULT 0");
    }
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE blog_pages DROP seo_title, DROP seo_description, DROP seo_noindex');
    }
    public function isTransactional(): bool { return false; }
}
