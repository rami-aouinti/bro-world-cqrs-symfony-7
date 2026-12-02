<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261203000100 extends AbstractMigration
{
    public function up(Schema $schema): void { $this->addSql('ALTER TABLE billing_invoice_documents ADD verified_recipient VARCHAR(254) DEFAULT NULL'); }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Invoice delivery records must be retained'); }
    public function isTransactional(): bool { return false; }
}
