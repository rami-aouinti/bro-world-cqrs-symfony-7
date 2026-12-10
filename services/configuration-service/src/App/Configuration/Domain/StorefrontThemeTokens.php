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

    private const PALETTE_FIELDS = ['primary', 'secondary', 'accent', 'background', 'surface'];

    private static function normalizePalette(mixed $input): array
    {
        if (!is_array($input) || array_diff(array_keys($input), self::PALETTE_FIELDS)) {
            throw new \InvalidArgumentException('Invalid storefront mode palette');
        }
        foreach ($input as $color) {
            if (!is_string($color) || !preg_match('/^#[0-9a-fA-F]{6}$/D', $color)) {
                throw new \InvalidArgumentException('Invalid storefront palette color');
            }
        }
        return $input;
    }

    public static function normalize(mixed $input): array
    {
        if (!is_array($input) || array_diff_key($input, self::DEFAULTS)) {
            throw new \InvalidArgumentException('Invalid storefront theme tokens');
        }
        $result = [];
        foreach (self::DEFAULTS as $id => $defaults) {
            $value = array_key_exists($id, $input) ? $input[$id] : [];
            if (!is_array($value) || array_diff_key($value, $defaults + ['light' => [], 'dark' => [], 'elevation' => 'default'])) {
                throw new \InvalidArgumentException('Invalid theme token fields');
            }
            $v = array_replace($defaults, $value);
            if (!is_int($v['radius']) || $v['radius'] < 0 || $v['radius'] > 32
                || !in_array($v['density'], ['compact', 'comfortable', 'spacious'], true)
                || !in_array($v['typography'], ['sans', 'serif'], true)
                || !is_string($v['accent']) || !preg_match('/^#[0-9a-fA-F]{6}$/D', $v['accent'])) {
                throw new \InvalidArgumentException('Invalid storefront design token');
            }
            foreach (['light', 'dark'] as $mode) {
                if (array_key_exists($mode, $value)) {
                    $v[$mode] = self::normalizePalette($value[$mode]);
                }
            }
            if (array_key_exists('elevation', $value) && !in_array($value['elevation'], ['default', 'flat', 'soft', 'material'], true)) {
                throw new \InvalidArgumentException('Invalid storefront elevation');
            }
            $result[$id] = $v;
        }
        return $result;
    }
}
