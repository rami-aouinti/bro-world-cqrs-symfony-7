<?php
declare(strict_types=1);

namespace App\Blog\Domain;

final class EditorialPage
{
    public private(set) ?PageEvent $latest = null;
    public private(set) ?PageEvent $live = null;
    public private(set) ?string $publicSlug = null;
    public private(set) bool $archived = false;

    public function apply(PageEvent $event): void
    {
        if ($this->latest && $event->version !== $this->latest->version + 1) {
            throw new \LogicException('Invalid page event sequence.');
        }
        $this->latest = $event;
        match ($event->type) {
            PageEventType::Published => [$this->live = $event, $this->publicSlug = $event->content->slug->value, $this->archived = false],
            PageEventType::Unpublished => $this->live = null,
            PageEventType::Archived => [$this->live = null, $this->archived = true],
            PageEventType::DraftRestored => $this->archived = false,
            PageEventType::DraftSaved => null,
        };
    }

    public function change(
        int $version, PageEventType $type, string $actor, ?PageContent $content = null, ?int $source = null,
    ): PageEvent {
        if ($version !== ($this->latest?->version ?? 0)) {
            throw new \DomainException('La page a changé. Rechargez-la avant de continuer.');
        }
        if ($this->archived && $type !== PageEventType::DraftRestored) {
            throw new \DomainException('Restaurez un brouillon avant de modifier cette page archivée.');
        }
        $content ??= $this->latest?->content ?? throw new \InvalidArgumentException('Contenu requis.');
        if ($this->publicSlug !== null && $content->slug->value !== $this->publicSlug) {
            throw new \DomainException('Le slug est verrouillé après la première publication.');
        }
        if ($type === PageEventType::Published && trim($content->description) === '') {
            throw new \InvalidArgumentException('Ajoutez du contenu avant de publier.');
        }
        $event = new PageEvent($version + 1, $type, $content, $actor, gmdate('Y-m-d H:i:s'), $source);
        $this->apply($event);

        return $event;
    }
}
