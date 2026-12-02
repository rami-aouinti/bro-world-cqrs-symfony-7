<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202130000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE blog_pages ADD archived TINYINT(1) NOT NULL DEFAULT 0');
        $this->addSql('CREATE TABLE blog_page_events (
            page_id CHAR(36) NOT NULL, version INT NOT NULL,
            type VARCHAR(32) NOT NULL, snapshot JSON NOT NULL,
            actor VARCHAR(255) NOT NULL, recorded_at DATETIME NOT NULL, restored_from INT DEFAULT NULL,
            PRIMARY KEY (page_id, version)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->addSql("INSERT INTO blog_page_events (page_id,version,type,snapshot,actor,recorded_at)
            SELECT id,version,IF(published=1,'published','draft_saved'),
              JSON_OBJECT('slug',slug,'title',title,'description',description,'category',category,'position',position),
              'migration',updated_at FROM blog_pages");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Rolling back would discard editorial revisions.');
    }

    public function isTransactional(): bool { return false; }
}
