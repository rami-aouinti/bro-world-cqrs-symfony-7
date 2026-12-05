<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205012100 extends AbstractMigration {
 public function up(Schema $schema):void{$this->addSql('ALTER TABLE newsletter_templates ADD blocks JSON DEFAULT NULL');}
 public function down(Schema $schema):void{$this->addSql('ALTER TABLE newsletter_templates DROP blocks');}
 public function isTransactional():bool{return false;}
}
