<?php
declare(strict_types=1);

namespace App\Blog\Application;

use App\Blog\Domain\{EditorialPage, EditorialPageRepository, PageContent};
use Ramsey\Uuid\Uuid;

final readonly class ChangePageHandler
{
    public function __construct(private EditorialPageRepository $repository) {}

    public function __invoke(ChangePage $command): array
    {
        $create = $command->id === null;
        $id = $command->id ?? Uuid::uuid4()->toString();
        if (!Uuid::isValid($id)) {
            throw new \InvalidArgumentException('Identifiant de page invalide.');
        }

        return $this->repository->write($id, $create, function (EditorialPage $page) use ($command, $id, $create) {
            $content = $command->content;
            if ($command->source !== null) {
                $saved = $this->repository->revision($id, $command->source)->content->toArray();
                $saved['slug'] = $page->publicSlug ?? $saved['slug'];
                $content = PageContent::fromArray($saved);
            }
            $event = $page->change($command->version, $command->type, $command->actor, $content, $command->source);

            return $this->repository->append($id, $page, $event, $create);
        });
    }
}
