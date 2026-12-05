<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205160000 extends AbstractMigration{
 public function up(Schema $schema):void{$this->addSql("ALTER TABLE newsletter_deliveries ADD variant CHAR(1) NOT NULL DEFAULT 'A', ADD INDEX delivery_variant(plan_id,variant,status)");}
 public function down(Schema $schema):void{$this->addSql('ALTER TABLE newsletter_deliveries DROP INDEX delivery_variant, DROP variant');}
 public function isTransactional():bool{return false;}
}
