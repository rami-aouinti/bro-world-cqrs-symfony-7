<?php
declare(strict_types=1);
namespace App\Configuration\Migration;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202030000 extends AbstractMigration {
 public function getDescription():string{return 'Add curated payment and shipping brand logos to the public shop configuration';}
 public function up(Schema $schema):void{
  $defaults=json_decode('{"paymentMethods":[{"id":"visa","name":"Visa","logoUrl":"https://cdn.simpleicons.org/visa/1434CB"},{"id":"mastercard","name":"Mastercard","logoUrl":"https://cdn.simpleicons.org/mastercard/EB001B"},{"id":"paypal","name":"PayPal","logoUrl":"https://cdn.simpleicons.org/paypal/003087"},{"id":"americanexpress","name":"American Express","logoUrl":"https://cdn.simpleicons.org/americanexpress/006FCF"},{"id":"klarna","name":"Klarna","logoUrl":"https://cdn.simpleicons.org/klarna/FFB3C7"},{"id":"applepay","name":"Apple Pay","logoUrl":"https://cdn.simpleicons.org/applepay/000000"},{"id":"googlepay","name":"Google Pay","logoUrl":"https://cdn.simpleicons.org/googlepay/4285F4"}],"shippingCarriers":[{"id":"dhl","name":"DHL","logoUrl":"https://cdn.simpleicons.org/dhl/D40511"},{"id":"dpd","name":"DPD","logoUrl":"https://cdn.simpleicons.org/dpd/DC0032"},{"id":"ups","name":"UPS","logoUrl":"https://cdn.simpleicons.org/ups/351C15"},{"id":"fedex","name":"FedEx","logoUrl":"https://cdn.simpleicons.org/fedex/4D148C"}]}',true,512,JSON_THROW_ON_ERROR);
  $patch=json_encode(['paymentMethods'=>$defaults['paymentMethods'],'shippingCarriers'=>$defaults['shippingCarriers']],JSON_THROW_ON_ERROR);
  $this->addSql('UPDATE shop_configuration SET settings=JSON_MERGE_PATCH(settings, ?), version=version+1, updated_at=UTC_TIMESTAMP() WHERE id=1',[$patch]);
 }
 public function down(Schema $schema):void{
  $this->addSql("UPDATE shop_configuration SET settings=JSON_REMOVE(settings, '$.paymentMethods', '$.shippingCarriers'), version=version+1, updated_at=UTC_TIMESTAMP() WHERE id=1");
 }
}
