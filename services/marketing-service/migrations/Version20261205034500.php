<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205034500 extends AbstractMigration {
 public function up(Schema $schema):void{$this->addSql('CREATE TABLE IF NOT EXISTS newsletter_html_handoffs (delivery_id CHAR(36) PRIMARY KEY, CONSTRAINT newsletter_html_delivery FOREIGN KEY(delivery_id) REFERENCES newsletter_deliveries(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4');}
 public function down(Schema $schema):void{$this->addSql('DROP TABLE newsletter_html_handoffs');}
 public function isTransactional():bool{return false;}
}
