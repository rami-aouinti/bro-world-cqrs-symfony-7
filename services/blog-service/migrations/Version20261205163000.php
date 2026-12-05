<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205163000 extends AbstractMigration {
 public function up(Schema $schema): void {
  $this->addSql('CREATE TABLE cms_editorial_metrics (page_id CHAR(36) NOT NULL, day DATE NOT NULL, views BIGINT UNSIGNED NOT NULL DEFAULT 0, hotspot_clicks BIGINT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY(page_id,day), INDEX idx_editorial_day(day)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 }
 public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Editorial analytics must be preserved.'); }
 public function isTransactional(): bool { return false; }
}
