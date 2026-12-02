<?php
declare(strict_types=1);

namespace App\Configuration\Domain;

enum ThemePreset: string
{
    case Midnight = 'midnight';
    case Emerald = 'emerald';
    case Graphite = 'graphite';
    case Royal = 'royal';
    case Bronze = 'bronze';
}
