<?php
declare(strict_types=1);

namespace App\Blog\Domain;

final readonly class PageContent
{
    public function __construct(
        public PageSlug $slug,
        public PageCategory $category,
        public string $title,
        public string $description,
        public int $position,
    ) {
        if (trim($title) === '' || mb_strlen($title) > 180 || mb_strlen($description) > 20000 ||
            $position < 0 || $position > 10000) {
            throw new \InvalidArgumentException('Titre, contenu ou position invalide.');
        }
    }

    public static function fromArray(array $data): self
    {
        foreach (['slug', 'category', 'title', 'description'] as $field) {
            if (!is_string($data[$field] ?? null)) {
                throw new \InvalidArgumentException('Champ invalide : '.$field);
            }
        }
        $category = PageCategory::tryFrom($data['category']);
        $position = $data['position'] ?? 0;
        if ($category === null || !is_int($position)) {
            throw new \InvalidArgumentException('Catégorie ou position invalide.');
        }

        return new self(new PageSlug($data['slug']), $category, trim($data['title']), $data['description'], $position);
    }

    public function toArray(): array
    {
        return [
            'slug' => $this->slug->value, 'category' => $this->category->value,
            'title' => $this->title, 'description' => $this->description, 'position' => $this->position,
        ];
    }
}
