<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205030000 extends AbstractMigration
{
    public function up(Schema $schema): void {$this->addSql('ALTER TABLE integration_jobs ADD result_json JSON DEFAULT NULL');}
    public function down(Schema $schema): void {$this->addSql('ALTER TABLE integration_jobs DROP result_json');}
    public function isTransactional(): bool{return false;}
}
