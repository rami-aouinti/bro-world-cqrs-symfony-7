<?php
declare(strict_types=1);

namespace App\Blog\Application;

use App\Blog\Domain\PageContent;

final readonly class PageInput
{
    public function __construct(public int $version, public ?PageContent $content, public bool $publish) {}

    public static function fromArray(array $data, bool $create, bool $withContent): self
    {
        $version = $create ? 0 : ($data['version'] ?? null);
        $publish = $data['published'] ?? false;
        if (!is_int($version) || (!$create && $version < 1) || !is_bool($publish)) {
            throw new \InvalidArgumentException('Version ou statut invalide.');
        }

        return new self($version, $withContent ? PageContent::fromArray($data) : null, $publish);
    }
}
