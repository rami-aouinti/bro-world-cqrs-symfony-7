<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261201021200 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE inventory_stock (id CHAR(36) PRIMARY KEY,product_id CHAR(36) NOT NULL UNIQUE,on_hand INT NOT NULL,reserved INT NOT NULL,closed TINYINT NOT NULL,version INT NOT NULL) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE inventory_inbox (aggregate_id CHAR(36) NOT NULL,playhead INT NOT NULL,PRIMARY KEY(aggregate_id,playhead)) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE inventory_outbox (id BIGINT AUTO_INCREMENT PRIMARY KEY,event_id CHAR(36) NOT NULL UNIQUE,aggregate_id CHAR(36) NOT NULL,playhead INT NOT NULL,published_at DATETIME(6) NULL,INDEX pending(published_at,id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE inventory_inbox'); $this->addSql('DROP TABLE inventory_outbox'); $this->addSql('DROP TABLE inventory_stock'); }
    public function isTransactional(): bool { return false; }
}
