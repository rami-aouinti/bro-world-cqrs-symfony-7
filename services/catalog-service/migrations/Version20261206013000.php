<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261206013000 extends AbstractMigration
{
 public function up(Schema $schema):void{$this->addSql('CREATE INDEX idx_catalog_promotion_window ON catalog_promotions(product_id,currency,active,starts_at,ends_at)');}
 public function down(Schema $schema):void{$this->addSql('DROP INDEX idx_catalog_promotion_window ON catalog_promotions');}
 public function isTransactional():bool{return false;}
}
