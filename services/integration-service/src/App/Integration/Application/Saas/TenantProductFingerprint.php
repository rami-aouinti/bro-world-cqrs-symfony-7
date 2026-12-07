<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final class TenantProductFingerprint
{
    /** Timestamps are deliberately excluded from business change detection. */
    public static function normalize(array $payload): array
    {
        $result=[];
        foreach (['productNumber','name','stock','active','updatedAt','createdAt'] as $field) {
            if (!array_key_exists($field,$payload)) continue;
            $value=$payload[$field];
            if ($value!==null && !match($field) {
                'stock'=>is_int($value),
                'active'=>is_bool($value),
                default=>is_string($value),
            }) {
                throw new \InvalidArgumentException('Invalid product field type.');
            }
            $result[$field]=$value;
        }
        ksort($result,SORT_STRING);
        return $result;
    }

    public static function hash(array $payload): string
    {
        $canonical=self::normalize($payload);
        unset($canonical['updatedAt'],$canonical['createdAt']);
        return hash('sha256',json_encode($canonical,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    }
}
