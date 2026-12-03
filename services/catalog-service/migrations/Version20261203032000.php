<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261203032000 extends AbstractMigration
{
    public function getDescription(): string { return 'Private S3 export storage with legacy MySQL download compatibility'; }
    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE catalog_export_jobs ADD storage_backend VARCHAR(8) NOT NULL DEFAULT 'mysql'");
    }
    public function down(Schema $schema): void
    {
        $this->abortIf(true, 'Downgrade requires migrating S3 export documents back to MySQL first.');
    }
    public function isTransactional(): bool { return false; }
}
