<?php
declare(strict_types=1);

namespace App\Configuration\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202110000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE shop_configuration_events (version INT NOT NULL PRIMARY KEY, type VARCHAR(50) NOT NULL, settings JSON NOT NULL, actor VARCHAR(255) NOT NULL, recorded_at DATETIME NOT NULL, source_version INT DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->addSql("INSERT INTO shop_configuration_events (version, type, settings, actor, recorded_at) SELECT version, 'configuration_imported', settings, 'migration', updated_at FROM shop_configuration WHERE id=1");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE shop_configuration_events');
    }

    public function isTransactional(): bool { return false; }
}
