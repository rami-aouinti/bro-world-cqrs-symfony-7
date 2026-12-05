<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205120000 extends AbstractMigration
{
    public function up(Schema $schema):void{$this->addSql('CREATE TABLE catalog_price_results (request_id CHAR(36) PRIMARY KEY, product_id CHAR(36) NOT NULL, fingerprint CHAR(64) NOT NULL, status VARCHAR(16) NOT NULL, reason VARCHAR(64) DEFAULT NULL, result_version INT DEFAULT NULL, created_at DATETIME NOT NULL, published_at DATETIME DEFAULT NULL, INDEX pending(published_at,created_at)) ENGINE=InnoDB');}
    public function down(Schema $schema):void{$this->addSql('DROP TABLE catalog_price_results');}
    public function isTransactional():bool{return false;}
}
