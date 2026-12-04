<?php
declare(strict_types=1);
namespace App\Homepage\Migration;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204210000 extends AbstractMigration {
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE homepage_layout (id INT PRIMARY KEY, version INT NOT NULL, draft JSON NOT NULL, published JSON DEFAULT NULL, published_at DATETIME DEFAULT NULL) ENGINE=InnoDB');
  $this->addSql("INSERT INTO homepage_layout (id,version,draft) VALUES (1,0,'{\"slides\":[],\"sections\":[\"campaigns\",\"featured\",\"favorites\",\"comparisons\",\"recent\"]}')");
 }
 public function down(Schema $schema):void {$this->addSql('DROP TABLE homepage_layout');}
 public function isTransactional():bool{return false;}
}
