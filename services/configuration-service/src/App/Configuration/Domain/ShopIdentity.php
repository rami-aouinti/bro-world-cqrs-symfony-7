<?php
declare(strict_types=1);

namespace App\Configuration\Domain;

final readonly class ShopIdentity
{
    public function __construct(
        public string $shopTitle,
        public string $shopDescription,
        public string $logo,
        public string $favicon,
        public string $signature,
    ) {
        if ($shopTitle === '') {
            throw new \InvalidArgumentException('Shop title required.');
        }
        self::validateHttpsUrl($logo, 'logo');
        self::validateHttpsUrl($favicon, 'favicon');
    }

    public static function validateHttpsUrl(string $value, string $field): void
    {
        if ($value === '') {
            return;
        }
        $url = parse_url($value);
        if (!filter_var($value, FILTER_VALIDATE_URL) || !is_array($url) ||
            ($url['scheme'] ?? '') !== 'https' || empty($url['host']) ||
            isset($url['user']) || isset($url['pass'])) {
            throw new \InvalidArgumentException('HTTPS URL required for '.$field);
        }
    }
}
