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
            'catalog_admin_listing_v1', 30
        );
    }

    public function remember(string $scope, array $criteria, callable $load): array
    {
        try {
            $pool = $this->pool();
            $generation = $pool->getItem('generation_'.$scope);
            if (!$generation->isHit()) {
                // No initialization write: it could overwrite concurrent invalidation.
                // A missing generation uses a stable initial namespace.
            }
            $key = hash('sha256', serialize([$scope, $generation->isHit() ? $generation->get() : 'initial', $criteria]));
            $item = $pool->getItem($key);
            if ($item->isHit() && is_array($item->get())) { return $item->get(); }
        } catch (\Throwable) {
            return $load();
        }
        // Keep loader outside the cache exception handler: never retry a failed query.
        $data = $load();
        try { $pool->save($item->set($data)->expiresAfter(30)); } catch (\Throwable) {}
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
