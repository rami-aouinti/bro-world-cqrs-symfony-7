<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\RedisAdapter;

final class ProductListingCache
{
    private ?RedisAdapter $pool = null;
    public function __construct(private readonly string $redisDsn, private readonly LoggerInterface $logger) {}

    private function pool(): RedisAdapter
    {
        return $this->pool ??= new RedisAdapter(
            RedisAdapter::createConnection($this->redisDsn, ['timeout'=>0.3,'read_timeout'=>0.3]),
            'catalog_admin_listing_v2', 30
        );
    }

    public function remember(string $scope, array $criteria, callable $load): array
    {
        // Never reuse an initial generation after Redis evicts its generation key.
        // On a missing marker, bypass the cache until a successful invalidation
        // establishes a generation. Existing data remains bounded by its TTL.
        try {
            $pool = $this->pool();
            $generation = $pool->getItem('generation_'.$scope);
            $token = $generation->get();
            if (!$generation->isHit() || !is_string($token) || !preg_match('/^[a-f0-9]{32}$/D', $token)) {
                $pool = null;
            } else {
                $key = hash('sha256', serialize([$scope, $token, $criteria]));
                $item = $pool->getItem($key);
                if ($item->isHit() && is_array($item->get())) {
                    return $item->get();
                }
            }
        } catch (\Throwable) {
            $pool = null;
        }

        // Do not catch loader failures as cache failures and run the query twice.
        $data = $load();
        if ($pool !== null) {
            try {
                // Invalidation may have occurred while the database was queried.
                // Never publish under a newer generation than the one we read.
                $current = $pool->getItem('generation_'.$scope);
                if ($current->isHit() && $current->get() === $token) {
                    $pool->save($item->set($data)->expiresAfter(random_int(25, 30)));
                }
            } catch (\Throwable) {}
        }
        return $data;
    }

    public function invalidate(string $scope): void
    {
        try {
            $pool = $this->pool();
            $item = $pool->getItem('generation_'.$scope);
            if (!$pool->save($item->set(bin2hex(random_bytes(16)))->expiresAfter(0))) {
                throw new \RuntimeException('Redis generation update failed');
            }
        } catch (\Throwable $e) {
            $this->logger->warning('Catalog listing cache invalidation unavailable', ['scope'=>$scope,'exception_class'=>$e::class]);
        }
    }
}
