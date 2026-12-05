<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205004000 extends AbstractMigration
{
    public function getDescription(): string {return 'Immutable campaign pricing snapshots per order';}
    public function up(Schema $schema): void {$this->addSql('CREATE TABLE order_campaign_claims (order_id CHAR(36) NOT NULL PRIMARY KEY, campaign_id CHAR(36) NOT NULL, campaign_version INT NOT NULL, campaign_name VARCHAR(200) NOT NULL, discount_cents BIGINT NOT NULL, INDEX idx_campaign_claims_campaign (campaign_id)) DEFAULT CHARACTER SET utf8mb4 ENGINE=InnoDB');}
    public function down(Schema $schema): void {$this->addSql('DROP TABLE order_campaign_claims');}
    public function isTransactional(): bool {return false;}
}
