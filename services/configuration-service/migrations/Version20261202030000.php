<?php
declare(strict_types=1);
namespace App\Configuration\Migration;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202030000 extends AbstractMigration {
 public function getDescription():string{return 'Add curated payment and shipping brand logos to the public shop configuration';}
 public function up(Schema $schema):void{
  $defaults=json_decode(\App\Configuration\ConfigurationValidator::DEFAULTS,true,512,JSON_THROW_ON_ERROR);
  $patch=json_encode(['paymentMethods'=>$defaults['paymentMethods'],'shippingCarriers'=>$defaults['shippingCarriers']],JSON_THROW_ON_ERROR);
  $this->addSql('UPDATE shop_configuration SET settings=JSON_MERGE_PATCH(settings, ?), version=version+1, updated_at=UTC_TIMESTAMP() WHERE id=1',[$patch]);
 }
 public function down(Schema $schema):void{
  $this->addSql("UPDATE shop_configuration SET settings=JSON_REMOVE(settings, '$.paymentMethods', '$.shippingCarriers'), version=version+1, updated_at=UTC_TIMESTAMP() WHERE id=1");
 }
}
