<?php
declare(strict_types=1);
namespace App\Configuration\Migration;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202020000 extends AbstractMigration {
 public function up(Schema $schema):void{
  $this->addSql('CREATE TABLE shop_configuration (id INT PRIMARY KEY, settings JSON NOT NULL, version INT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $this->addSql('INSERT INTO shop_configuration(id,settings,updated_at) VALUES(1,?,UTC_TIMESTAMP())',['{"shopTitle":"Bro World","shopDescription":"Entdecke unseren Shop und erfahre mehr über unser Projekt.","facebookUrl":"","instagramUrl":"","phone":"","email":"","whatsappNumber":"","street":"","postalCode":"","city":"","country":"","openingHours":"","logo":"","favicon":"","signature":"","theme":"midnight","paymentMethods":[{"id":"visa","name":"Visa","logoUrl":"https://cdn.simpleicons.org/visa/1434CB"},{"id":"mastercard","name":"Mastercard","logoUrl":"https://cdn.simpleicons.org/mastercard/EB001B"},{"id":"paypal","name":"PayPal","logoUrl":"https://cdn.simpleicons.org/paypal/003087"},{"id":"americanexpress","name":"American Express","logoUrl":"https://cdn.simpleicons.org/americanexpress/006FCF"},{"id":"klarna","name":"Klarna","logoUrl":"https://cdn.simpleicons.org/klarna/FFB3C7"},{"id":"applepay","name":"Apple Pay","logoUrl":"https://cdn.simpleicons.org/applepay/000000"},{"id":"googlepay","name":"Google Pay","logoUrl":"https://cdn.simpleicons.org/googlepay/4285F4"}],"shippingCarriers":[{"id":"dhl","name":"DHL","logoUrl":"https://cdn.simpleicons.org/dhl/D40511"},{"id":"dpd","name":"DPD","logoUrl":"https://cdn.simpleicons.org/dpd/DC0032"},{"id":"ups","name":"UPS","logoUrl":"https://cdn.simpleicons.org/ups/351C15"},{"id":"fedex","name":"FedEx","logoUrl":"https://cdn.simpleicons.org/fedex/4D148C"}],"themes":{"midnight":{"primary":"#152235","secondary":"#344457","accent":"#3156d3"},"emerald":{"primary":"#064e3b","secondary":"#047857","accent":"#047857"},"graphite":{"primary":"#18181b","secondary":"#3f3f46","accent":"#52525b"},"royal":{"primary":"#172554","secondary":"#1d4ed8","accent":"#1d4ed8"},"bronze":{"primary":"#292524","secondary":"#57534e","accent":"#8a6333"}}}']);
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE shop_configuration');}
 public function isTransactional():bool{return false;}
}
