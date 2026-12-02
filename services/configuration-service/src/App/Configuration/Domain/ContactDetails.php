<?php
declare(strict_types=1);

namespace App\Configuration\Domain;

final readonly class ContactDetails
{
    public function __construct(
        public string $phone,
        public string $email,
        public string $whatsappNumber,
        public string $street,
        public string $postalCode,
        public string $city,
        public string $country,
        public string $openingHours,
        public string $facebookUrl,
        public string $instagramUrl,
    ) {
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email.');
        }
        foreach ([$phone, $whatsappNumber] as $number) {
            if ($number !== '' && !preg_match('/^\+[1-9][0-9]{6,14}$/D', $number)) {
                throw new \InvalidArgumentException('Use international phone format.');
            }
        }
        foreach (['facebook.com' => $facebookUrl, 'instagram.com' => $instagramUrl] as $host => $url) {
            if ($url === '') {
                continue;
            }
            ShopIdentity::validateHttpsUrl($url, $host);
            if (!in_array(strtolower(parse_url($url, PHP_URL_HOST)), [$host, 'www.'.$host], true)) {
                throw new \InvalidArgumentException('Invalid social URL.');
            }
        }
    }
}
