<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205160500 extends AbstractMigration{
 public function up(Schema $schema):void{
  $this->addSql("CREATE TABLE newsletter_campaign_links (id CHAR(64) PRIMARY KEY,plan_id CHAR(36) NOT NULL,variant CHAR(1) NOT NULL,block_index INT UNSIGNED NOT NULL,destination VARCHAR(1024) NOT NULL,requests BIGINT UNSIGNED NOT NULL DEFAULT 0,INDEX campaign_links(plan_id,variant)) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4");
  $this->addSql("ALTER TABLE newsletter_deliveries ADD tracking_mode TINYINT UNSIGNED NULL");
 }
 public function down(Schema $schema):void{$this->addSql('ALTER TABLE newsletter_deliveries DROP tracking_mode');$this->addSql('DROP TABLE newsletter_campaign_links');}
 public function isTransactional():bool{return false;}
}
