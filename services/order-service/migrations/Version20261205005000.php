<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205005000 extends AbstractMigration
{
    public function getDescription(): string {return 'Campaign redemption limits, release audit and per-campaign locks';}
    public function up(Schema $schema): void {
        $this->addSql('ALTER TABLE order_campaign_claims ADD owner_hash VARCHAR(128) DEFAULT NULL, ADD released_at DATETIME DEFAULT NULL, ADD INDEX idx_campaign_claims_active (campaign_id,released_at)');
        $this->addSql('UPDATE order_campaign_claims c JOIN shop_orders o ON o.id=c.order_id SET c.owner_hash=o.owner_hash,c.released_at=CASE WHEN o.status=\'cancelled\' THEN UTC_TIMESTAMP() ELSE NULL END');
        $this->addSql('CREATE TABLE order_campaign_locks (campaign_id CHAR(36) NOT NULL PRIMARY KEY) DEFAULT CHARACTER SET utf8mb4 ENGINE=InnoDB');
    }
    public function down(Schema $schema): void {
        $this->addSql('DROP TABLE order_campaign_locks');
        $this->addSql('ALTER TABLE order_campaign_claims DROP INDEX idx_campaign_claims_active,DROP owner_hash,DROP released_at');
    }
    public function isTransactional(): bool {return false;}
}
