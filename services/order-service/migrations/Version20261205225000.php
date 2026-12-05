<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205225000 extends AbstractMigration
{
    public function getDescription():string{return 'Persist mixed refund confirmation versions';}
    public function up(Schema $schema):void{
        $this->addSql('ALTER TABLE order_mixed_refunds ADD version INT UNSIGNED DEFAULT NULL, ADD UNIQUE KEY uniq_mixed_refund_version(order_id,version)');
    }
    public function down(Schema $schema):void{$this->throwIrreversibleMigrationException('Refund confirmation versions must be retained');}
    public function isTransactional():bool{return false;}
}
