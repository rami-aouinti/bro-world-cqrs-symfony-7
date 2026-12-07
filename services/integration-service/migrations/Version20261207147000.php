<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207147000 extends AbstractMigration
{
    public function getDescription(): string { return 'Bounded tenant sync message republication'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE saas_sync_jobs ADD publication_count INT UNSIGNED NOT NULL DEFAULT 0');
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Publication history must be retained.'); }
    public function isTransactional(): bool { return false; }
}
