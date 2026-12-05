<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205161500 extends AbstractMigration {
 public function up(Schema $schema): void {
  $this->addSql('CREATE TABLE cms_media (id CHAR(36) NOT NULL, object_key VARCHAR(100) NOT NULL, filename VARCHAR(255) NOT NULL, alt_text VARCHAR(255) NOT NULL, folder VARCHAR(120) NOT NULL, mime VARCHAR(40) NOT NULL, bytes INT NOT NULL, width INT NOT NULL, height INT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(id), UNIQUE KEY uniq_cms_object(object_key), INDEX idx_cms_folder(folder,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('CMS media metadata must be preserved.'); }
 public function isTransactional(): bool { return false; }
}
