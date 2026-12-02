<?php
declare(strict_types=1);

namespace App\Configuration\Infrastructure;

use App\Configuration\Domain\{ConfigurationEvent, ConfigurationEventType, ShopConfiguration, ShopConfigurationRepository};
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class DbalShopConfigurationRepository implements ShopConfigurationRepository
{
    public function __construct(private Connection $db) {}

    public function write(callable $operation): mixed
    {
        return $this->db->transactional(function () use ($operation) {
            $this->db->fetchOne('SELECT id FROM shop_configuration WHERE id=1 FOR UPDATE');

            return $operation();
        });
    }

    public function load(): ShopConfiguration
    {
        $configuration = new ShopConfiguration();
        foreach ($this->db->iterateAssociative('SELECT * FROM shop_configuration_events ORDER BY version') as $row) {
            $configuration->apply(self::event($row));
        }

        return $configuration;
    }

    public function revision(int $version): ConfigurationEvent
    {
        $row = $this->db->fetchAssociative('SELECT * FROM shop_configuration_events WHERE version=?', [$version]);
        if (!$row) {
            throw new NotFoundHttpException('Révision introuvable.');
        }

        return self::event($row);
    }

    public function append(ConfigurationEvent $event): void
    {
        $settings = json_encode($event->settings, JSON_THROW_ON_ERROR);
        $this->db->insert('shop_configuration_events', [
            'version' => $event->version,
            'type' => $event->type->value,
            'settings' => $settings,
            'actor' => $event->actor,
            'recorded_at' => $event->recordedAt,
            'source_version' => $event->sourceVersion,
        ]);
        if ($event->type !== ConfigurationEventType::DraftSaved) {
            $this->db->update('shop_configuration', [
                'version' => $event->version,
                'settings' => $settings,
                'updated_at' => $event->recordedAt,
            ], ['id' => 1]);
        }
    }

    private static function event(array $row): ConfigurationEvent
    {
        return new ConfigurationEvent(
            (int) $row['version'],
            ConfigurationEventType::from($row['type']),
            json_decode($row['settings'], true, flags: JSON_THROW_ON_ERROR),
            $row['actor'],
            $row['recorded_at'],
            $row['source_version'] === null ? null : (int) $row['source_version'],
        );
    }
}
