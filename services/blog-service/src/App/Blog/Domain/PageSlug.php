<?php
declare(strict_types=1);

namespace App\Blog\Domain;

final readonly class PageSlug
{
    public function __construct(public string $value)
    {
        if (strlen($value) > 120 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $value)) {
            throw new \InvalidArgumentException('Le slug doit contenir uniquement des lettres minuscules, des chiffres et des tirets.');
        }
    }
}
