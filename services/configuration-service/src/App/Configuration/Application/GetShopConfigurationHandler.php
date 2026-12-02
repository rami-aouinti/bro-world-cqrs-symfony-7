<?php
declare(strict_types=1);

namespace App\Configuration\Application;

use Doctrine\DBAL\Connection;

final readonly class GetShopConfigurationHandler
{
    public function __construct(private Connection $db) {}

    public function __invoke(GetShopConfiguration $query): array
    {
        $row = $query->admin
            ? $this->db->fetchAssociative('SELECT e.settings, e.version, e.recorded_at AS updated_at, p.version AS published_version FROM shop_configuration_events e CROSS JOIN shop_configuration p WHERE p.id=1 ORDER BY e.version DESC LIMIT 1')
            : $this->db->fetchAssociative('SELECT settings, version, updated_at FROM shop_configuration WHERE id=1');
        if (!$row) {
            throw new \RuntimeException('Configuration missing.');
        }
        $result = [
            'settings' => json_decode($row['settings'], true, flags: JSON_THROW_ON_ERROR),
            'version' => (int) $row['version'],
            'updatedAt' => $row['updated_at'],
        ];
        if ($query->admin) {
            $result['publishedVersion'] = (int) $row['published_version'];
        }

        return $result;
    }

    public function history(int $before): array
    {
        return $this->db->fetchAllAssociative(
            'SELECT version, type, actor, recorded_at, source_version FROM shop_configuration_events WHERE version < ? ORDER BY version DESC LIMIT 30',
            [$before],
        );
    }
}
