<?php
declare(strict_types=1);

namespace App\Blog\Application;

use App\Blog\Domain\{PageContent, PageEventType};

final readonly class ChangePage
{
    public function __construct(
        public ?string $id,
        public int $version,
        public PageEventType $type,
        public string $actor,
        public ?PageContent $content = null,
        public ?int $source = null,
    ) {}
}
