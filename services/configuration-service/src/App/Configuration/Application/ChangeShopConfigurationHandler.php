<?php
declare(strict_types=1);

namespace App\Configuration\Application;

use App\Configuration\ConfigurationValidator;
use App\Configuration\Domain\{ConfigurationEventType, ShopConfigurationRepository};

final readonly class ChangeShopConfigurationHandler
{
    public function __construct(private ShopConfigurationRepository $repository, private ConfigurationValidator $validator) {}

    public function __invoke(ChangeShopConfiguration $command): array
    {
        return $this->repository->write(function () use ($command) {
            $configuration = $this->repository->load();
            $settings = match ($command->type) {
                ConfigurationEventType::DraftSaved => $command->settings ?? throw new \InvalidArgumentException('Settings required.'),
                ConfigurationEventType::Published => $command->settings ?? $configuration->latest()->settings,
                ConfigurationEventType::Restored => $this->repository->revision($command->sourceVersion ?? throw new \InvalidArgumentException('Revision required.'))->settings,
                ConfigurationEventType::Imported => throw new \LogicException('Import is reserved for migration.'),
            };
            $event = $configuration->change(
                $command->version, $command->type, $this->validator->validate($settings), $command->actor, $command->sourceVersion,
            );
            $this->repository->append($event);

            return [
                'settings' => $event->settings,
                'version' => $event->version,
                'updatedAt' => $event->recordedAt,
                'publishedVersion' => $configuration->published()->version,
            ];
        });
    }
}
