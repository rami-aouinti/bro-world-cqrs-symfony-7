<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205130000 extends AbstractMigration
{
    public function up(Schema $schema):void{$this->addSql('CREATE TABLE integration_stock_requests (event_id CHAR(36) PRIMARY KEY, connection_id CHAR(36) NOT NULL, external_id CHAR(32) NOT NULL, product_id CHAR(36) NOT NULL, idempotency_key VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, expected_version INT NOT NULL, expected_on_hand INT NOT NULL, new_on_hand INT NOT NULL, policy_version INT NOT NULL, created_at DATETIME NOT NULL, published_at DATETIME DEFAULT NULL, result_status VARCHAR(16) DEFAULT NULL, reason VARCHAR(64) DEFAULT NULL, result_version INT DEFAULT NULL, confirmed_at DATETIME DEFAULT NULL, UNIQUE KEY uniq_request(connection_id,idempotency_key), INDEX pending(published_at,created_at)) ENGINE=InnoDB');}
    public function down(Schema $schema):void{$this->addSql('DROP TABLE integration_stock_requests');}
    public function isTransactional():bool{return false;}
}
