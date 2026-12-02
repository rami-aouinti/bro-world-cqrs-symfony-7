<?php
declare(strict_types=1);

namespace App\Blog\Domain;

interface EditorialPageRepository
{
    public function write(string $id, bool $create, callable $operation): array;

    public function revision(string $id, int $version): PageEvent;

    public function append(string $id, EditorialPage $page, PageEvent $event, bool $create): array;
}
