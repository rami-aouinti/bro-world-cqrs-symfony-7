<?php
declare(strict_types=1);

namespace App\Configuration\Domain;

final class StorefrontThemeTokens
{
    private const DEFAULTS = [
        'marketplace' => ['radius' => 12, 'density' => 'compact', 'typography' => 'sans', 'accent' => '#3156d3'],
        'luxury' => ['radius' => 0, 'density' => 'spacious', 'typography' => 'serif', 'accent' => '#8a6333'],
        'next' => ['radius' => 24, 'density' => 'comfortable', 'typography' => 'sans', 'accent' => '#5031a0'],
    ];

    public static function normalize(mixed $input): array
    {
        if (!is_array($input) || array_diff_key($input, self::DEFAULTS)) {
            throw new \InvalidArgumentException('Invalid storefront theme tokens');
        }
        $result = [];
        foreach (self::DEFAULTS as $id => $defaults) {
            $value = array_key_exists($id, $input) ? $input[$id] : [];
            if (!is_array($value) || array_diff_key($value, $defaults)) {
                throw new \InvalidArgumentException('Invalid theme token fields');
            }
            $v = array_replace($defaults, $value);
            if (!is_int($v['radius']) || $v['radius'] < 0 || $v['radius'] > 32
                || !in_array($v['density'], ['compact', 'comfortable', 'spacious'], true)
                || !in_array($v['typography'], ['sans', 'serif'], true)
                || !is_string($v['accent']) || !preg_match('/^#[0-9a-fA-F]{6}$/D', $v['accent'])) {
                throw new \InvalidArgumentException('Invalid storefront design token');
            }
            $result[$id] = $v;
        }
        return $result;
    }
}
