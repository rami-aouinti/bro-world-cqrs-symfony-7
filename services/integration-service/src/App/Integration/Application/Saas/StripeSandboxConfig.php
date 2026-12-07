<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final readonly class StripeSandboxConfig
{
    /** @param array<string,string> $prices */
    public function __construct(
        #[\SensitiveParameter] private string $secretKey,
        private array $prices,
        public string $portalOrigin,
    ) {
        if (!preg_match('/^sk_test_[A-Za-z0-9_]+$/D', $secretKey)) {
            throw new \InvalidArgumentException('A Stripe test secret key is required.');
        }
        foreach (Plan::cases() as $plan) {
            if (!is_string($prices[$plan->value] ?? null) || !preg_match('/^price_[A-Za-z0-9_]+$/D', $prices[$plan->value])) {
                throw new \InvalidArgumentException('Invalid Stripe price configuration.');
            }
        }
        if (count(array_unique(array_map(fn (Plan $plan): string => $prices[$plan->value], Plan::cases()))) !== count(Plan::cases())) {
            throw new \InvalidArgumentException('Each plan requires a distinct price.');
        }
        $parts = parse_url($portalOrigin);
        if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
            || isset($parts['user'], $parts['pass']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment']) || !in_array($parts['path'] ?? '', ['', '/'], true)
            || !filter_var($portalOrigin, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException('A trusted HTTPS portal origin is required.');
        }
    }

    public function priceFor(Plan $plan): string
    {
        return $this->prices[$plan->value];
    }

    public function secretKey(): string
    {
        return $this->secretKey;
    }

    public function __debugInfo(): array
    {
        return ['prices' => $this->prices, 'portalOrigin' => $this->portalOrigin, 'secretKey' => '[redacted]'];
    }
}
