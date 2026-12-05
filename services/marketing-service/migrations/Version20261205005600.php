<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205005600 extends AbstractMigration
{
    public function getDescription():string{return 'Daily anonymous campaign interaction counters';}
    public function up(Schema $schema):void{
        $this->addSql('CREATE TABLE campaign_daily_metrics (campaign_id CHAR(36) NOT NULL, day DATE NOT NULL, impressions BIGINT UNSIGNED NOT NULL DEFAULT 0, clicks BIGINT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY(campaign_id,day)) ENGINE=InnoDB');
    }
    public function down(Schema $schema):void{$this->addSql('DROP TABLE campaign_daily_metrics');}
    public function isTransactional():bool{return false;}
}
