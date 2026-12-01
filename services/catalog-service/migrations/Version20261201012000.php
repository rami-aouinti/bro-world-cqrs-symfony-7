<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201012000 extends AbstractMigration
{
    public function getDescription(): string { return 'Catalog transactional outbox and consumer inbox'; }
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE catalog_outbox (id BIGINT AUTO_INCREMENT PRIMARY KEY, event_id CHAR(36) NOT NULL UNIQUE, aggregate_id CHAR(36) NOT NULL, playhead INT NOT NULL, correlation_id CHAR(36) NOT NULL, causation_id CHAR(36) NOT NULL, created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6), published_at DATETIME(6) NULL, UNIQUE KEY stream_position (aggregate_id, playhead), INDEX pending (published_at, id)) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE catalog_inbox (consumer VARCHAR(64) NOT NULL, event_id CHAR(36) NOT NULL, aggregate_id CHAR(36) NOT NULL, playhead INT NOT NULL, processed_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6), PRIMARY KEY (consumer,event_id), INDEX stream_position (aggregate_id,playhead)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE catalog_inbox');
        $this->addSql('DROP TABLE catalog_outbox');
    }
    public function isTransactional(): bool { return false; }
}
