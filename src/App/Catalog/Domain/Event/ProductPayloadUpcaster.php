<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

final class ProductPayloadUpcaster
{
    /** Convert the original flat v1 price into the v2 nested price contract. */
    public static function price(array $data): array
    {
        $version = $data['schema_version'] ?? 1;
        if ($version === 1) {
            $data['price'] = ['cents' => $data['cents'], 'currency' => $data['currency']];
            unset($data['cents'], $data['currency']);
            $data['schema_version'] = 2;
        } elseif ($version !== 2) {
            throw new \InvalidArgumentException('Unsupported product event schema version.');
        }
        return $data;
    }
}
