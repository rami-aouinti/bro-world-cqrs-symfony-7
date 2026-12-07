<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207030000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Introduce tenant connection ownership registry without assigning legacy platform connections';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE saas_connection_ownership (connection_id CHAR(36) NOT NULL PRIMARY KEY, organization_id CHAR(36) NOT NULL, created_at DATETIME NOT NULL, INDEX idx_saas_connection_org (organization_id, connection_id), CONSTRAINT fk_saas_connection_owner FOREIGN KEY (organization_id) REFERENCES saas_organizations(id) ON DELETE RESTRICT, CONSTRAINT fk_saas_connection_resource FOREIGN KEY (connection_id) REFERENCES integration_connections(id) ON DELETE RESTRICT) ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Tenant ownership must not be discarded by automated rollback.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
