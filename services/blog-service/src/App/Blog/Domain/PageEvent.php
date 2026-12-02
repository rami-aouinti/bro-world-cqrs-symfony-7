<?php
declare(strict_types=1);

namespace App\Blog\Domain;

final readonly class PageEvent
{
    public function __construct(
        public int $version,
        public PageEventType $type,
        public PageContent $content,
        public string $actor,
        public string $recordedAt,
        public ?int $restoredFrom = null,
    ) {}
}
