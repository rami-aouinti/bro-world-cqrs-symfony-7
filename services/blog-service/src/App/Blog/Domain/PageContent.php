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
        public string $seo_title = '',
        public string $seo_description = '',
        public bool $seo_noindex = false,
    ) {
        if (trim($title) === '' || mb_strlen($title) > 180 || mb_strlen($description) > 20000 ||
            mb_strlen($seo_title) > 180 || mb_strlen($seo_description) > 320 ||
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

        $seoTitle = $data['seo_title'] ?? '';
        $seoDescription = $data['seo_description'] ?? '';
        $noindex = $data['seo_noindex'] ?? false;
        if (!is_string($seoTitle) || !is_string($seoDescription) || !is_bool($noindex)) {
            throw new \InvalidArgumentException('Invalid SEO metadata.');
        }
        return new self(new PageSlug($data['slug']), $category, trim($data['title']), $data['description'], $position, trim($seoTitle), trim($seoDescription), $noindex);
    }

    public function toArray(): array
    {
        return [
            'slug' => $this->slug->value, 'category' => $this->category->value,
            'title' => $this->title, 'description' => $this->description, 'position' => $this->position,
            'seo_title' => $this->seo_title, 'seo_description' => $this->seo_description, 'seo_noindex' => $this->seo_noindex,
        ];
    }
}
