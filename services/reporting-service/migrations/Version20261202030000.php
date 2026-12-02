<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202030000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE reporting_commerce_fact (
            type VARCHAR(48) CHARACTER SET ascii NOT NULL,
            id CHAR(36) CHARACTER SET ascii NOT NULL,
            day_utc DATE NOT NULL,
            currency CHAR(3) CHARACTER SET ascii NOT NULL,
            amount_minor BIGINT UNSIGNED NOT NULL,
            country CHAR(2) CHARACTER SET ascii DEFAULT NULL,
            line_items JSON NOT NULL,
            fingerprint CHAR(64) CHARACTER SET ascii NOT NULL,
            PRIMARY KEY (type, id),
            INDEX reporting_commerce_day (day_utc, currency, type)
        ) ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('The commerce facts contain retained reporting history.');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
