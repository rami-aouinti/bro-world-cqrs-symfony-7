<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202010000 extends AbstractMigration {
 public function up(Schema $schema):void{
  $this->addSql("CREATE TABLE blog_pages (id CHAR(36) PRIMARY KEY, slug VARCHAR(120) NOT NULL UNIQUE, category VARCHAR(16) NOT NULL, title VARCHAR(180) NOT NULL, description TEXT NOT NULL, position INT NOT NULL DEFAULT 0, published TINYINT(1) NOT NULL DEFAULT 0, version INT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL, INDEX footer_order(published,category,position,title)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $this->addSql("CREATE TABLE blog_footer (id INT PRIMARY KEY, settings JSON NOT NULL, version INT NOT NULL DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $this->addSql("INSERT INTO blog_footer(id,settings) VALUES(1,JSON_OBJECT())");
  foreach([['about-bro-world','company','About Bro World','Bro World est un projet de boutique en ligne de démonstration.',1],['megastore','company','Megastore','Informations à venir.',0],['jobs','company','Jobs','Informations à venir.',0],['blog','company','Blog','Bienvenue sur le blog Bro World.',1],['contact','service','Contact','Les coordonnées seront ajoutées par l’administration.',1],['faq','service','FAQ','Informations à venir.',0],['shipping-returns','service','Versand & Retouren','Informations à venir.',0],['payment-methods','service','Zahlarten','Les paiements sont en environnement de démonstration.',1],['terms','legal','AGB','À compléter avant toute activité commerciale réelle.',0],['privacy','legal','Datenschutz','À compléter avant toute activité commerciale réelle.',0],['imprint','legal','Impressum','À compléter avant toute activité commerciale réelle.',0]] as $i=>$p){
   $this->addSql('INSERT INTO blog_pages(id,slug,category,title,description,position,published,updated_at) VALUES(UUID(),?,?,?,?,?,?,UTC_TIMESTAMP())',[$p[0],$p[1],$p[2],$p[3],$i*10,$p[4]]);
  }
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE blog_footer');$this->addSql('DROP TABLE blog_pages');}
 public function isTransactional():bool{return false;}
}
