<?php
declare(strict_types=1);

namespace App\Configuration\Domain;

final class ShopConfiguration
{
    private ?ConfigurationEvent $published = null;
    private ?ConfigurationEvent $latest = null;

    public function apply(ConfigurationEvent $event): void
    {
        if ($this->latest && $event->version !== $this->latest->version + 1) {
            throw new \LogicException('Configuration stream versions must be consecutive.');
        }
        $this->latest = $event;
        if ($event->type !== ConfigurationEventType::DraftSaved) {
            $this->published = $event;
        }
    }

    public function latest(): ConfigurationEvent
    {
        return $this->latest ?? throw new \LogicException('Configuration has not been initialized.');
    }

    public function published(): ConfigurationEvent
    {
        return $this->published ?? throw new \LogicException('Configuration has not been published.');
    }

    public function change(
        int $expectedVersion,
        ConfigurationEventType $type,
        array $settings,
        string $actor,
        ?int $sourceVersion = null,
    ): ConfigurationEvent {
        if ($expectedVersion !== $this->latest()->version) {
            throw new \DomainException('La configuration a changé. Rechargez-la avant de continuer.');
        }
        $event = new ConfigurationEvent($expectedVersion + 1, $type, $settings, $actor, gmdate('Y-m-d H:i:s'), $sourceVersion);
        $this->apply($event);

        return $event;
    }
}
