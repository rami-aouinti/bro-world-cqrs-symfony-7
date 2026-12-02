<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202210000 extends AbstractMigration
{
    public function getDescription(): string { return 'Persist validated invoice snapshot before payment'; }
    public function up(Schema $schema): void { if (!$schema->getTable('shop_orders')->hasColumn('invoice_snapshot')) $this->addSql('ALTER TABLE shop_orders ADD invoice_snapshot JSON DEFAULT NULL'); }
    public function isTransactional(): bool { return false; }
    public function down(Schema $schema): void { $this->addSql('ALTER TABLE shop_orders DROP invoice_snapshot'); }
}
