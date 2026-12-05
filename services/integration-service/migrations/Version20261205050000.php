<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205050000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE integration_checkpoints (job_id CHAR(36) PRIMARY KEY, next_page INT NOT NULL DEFAULT 1, invalid_count INT NOT NULL DEFAULT 0, completed TINYINT(1) NOT NULL DEFAULT 0, FOREIGN KEY (job_id) REFERENCES integration_jobs(id)) ENGINE=InnoDB');
        $this->addSql('CREATE TABLE integration_staged_products (job_id CHAR(36) NOT NULL, external_id CHAR(32) NOT NULL, payload JSON NOT NULL, PRIMARY KEY(job_id,external_id), FOREIGN KEY(job_id) REFERENCES integration_jobs(id)) ENGINE=InnoDB');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE integration_staged_products');
        $this->addSql('DROP TABLE integration_checkpoints');
    }
    public function isTransactional(): bool{return false;}
}
