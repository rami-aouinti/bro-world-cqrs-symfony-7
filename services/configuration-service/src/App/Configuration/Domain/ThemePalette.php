<?php
declare(strict_types=1);

namespace App\Configuration\Domain;

final readonly class ThemePalette
{
    public function __construct(public string $primary, public string $secondary, public string $accent)
    {
        foreach (get_object_vars($this) as $color) {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/D', $color)) {
                throw new \InvalidArgumentException('Theme colors must be hexadecimal.');
            }
        }
    }

    public static function fromArray(mixed $input): self
    {
        foreach (['primary', 'secondary', 'accent'] as $key) {
            if (!is_array($input) || !is_string($input[$key] ?? null)) {
                throw new \InvalidArgumentException('Missing theme color: '.$key);
            }
        }

        return new self($input['primary'], $input['secondary'], $input['accent']);
    }
}
