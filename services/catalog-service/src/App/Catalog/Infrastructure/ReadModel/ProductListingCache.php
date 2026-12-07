<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use App\Catalog\Infrastructure\Monitoring\CatalogCacheMetrics;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\RedisAdapter;

final class ProductListingCache
{
    private ?\Redis $redis = null;
    private const PREFIX = 'catalog:listing:v3:';

    public function __construct(private readonly string $redisDsn, private readonly LoggerInterface $logger) {}

    private function connection(): \Redis
    {
        if ($this->redis === null) {
            $client = RedisAdapter::createConnection($this->redisDsn, [
                'class' => \Redis::class, 'timeout' => 0.3, 'read_timeout' => 0.3,
            ]);
            if (!$client instanceof \Redis) {
                throw new \RuntimeException('Expected native Redis client');
            }
            $this->redis = $client;
        }
        return $this->redis;
    }

    private function generationKey(string $scope): string
    {
        return self::PREFIX.'generation:'.hash('sha256', $scope);
    }

    private function generation(\Redis $redis, string $key): ?string
    {
        $token = $redis->get($key);
        if ($token === false) {
            // SET NX never overwrites a concurrent invalidation or initializer.
            $redis->set($key, bin2hex(random_bytes(16)), ['nx']);
            $token = $redis->get($key);
        }
        return is_string($token) && preg_match('/^[a-f0-9]{32}$/D', $token) ? $token : null;
    }

    private function read(\Redis $redis, string $generationKey, string $key, string $token): ?array
    {
        $raw = $redis->eval(
            "if redis.call('GET', KEYS[1]) == ARGV[1] then return redis.call('GET', KEYS[2]) end return false",
            [$generationKey, $key, $token], 2
        );
        if (!is_string($raw)) {
            return null;
        }
        $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        return is_array($decoded) ? $decoded : null;
    }

    public function remember(string $scope, array $criteria, callable $load): array
    {
        $redis = null;
        $token = null;
        $key = null;
        $lock = null;
        $owner = null;
        $owned = false;
        $contended = false;
        $generationKey = $this->generationKey($scope);
        try {
            $redis = $this->connection();
            $token = $this->generation($redis, $generationKey);
            if ($token !== null) {
                $key = self::PREFIX.'data:'.hash('sha256', serialize([$scope, $token, $criteria]));
                $cached = $this->read($redis, $generationKey, $key, $token);
                if ($cached !== null) {
                    CatalogCacheMetrics::record($redis, $scope, ...($contended ? ['hits', 'contentions'] : ['hits']));
                    return $cached;
                }
                $lock = $key.':lock';
                $owner = bin2hex(random_bytes(16));
                $owned = (bool) $redis->set($lock, $owner, ['nx', 'px' => 5000]);
                if ($owned) {
                    // Another request may have filled the cache just before acquisition.
                    $cached = $this->read($redis, $generationKey, $key, $token);
                    if ($cached !== null) {
                        $this->release($redis, $lock, $owner);
                        CatalogCacheMetrics::record($redis, $scope, ...($contended ? ['hits', 'contentions'] : ['hits']));
                    return $cached;
                    }
                } else {
                    $contended = true;
                    // Limit contention delay: four short waits, then load directly.
                    $deadline = hrtime(true) + 120_000_000;
                    for ($i = 0; $i < 4 && hrtime(true) < $deadline; ++$i) {
                        usleep(random_int(15000, 30000));
                        $cached = $this->read($redis, $generationKey, $key, $token);
                        if ($cached !== null) {
                            CatalogCacheMetrics::record($redis, $scope, ...($contended ? ['hits', 'contentions'] : ['hits']));
                    return $cached;
                        }
                    }
                }
            }
        } catch (\Throwable) {
            if ($owned && $redis !== null && $lock !== null && $owner !== null) {
                $this->release($redis, $lock, $owner);
            }
            $owned = false;
            $redis = null;
            $this->redis = null;
        }

        try {
            // Loader exceptions propagate once. Contenders can fall back without publishing.
            if ($redis !== null) {
                $events = ['misses'];
                if ($contended) {
                    $events[] = 'contentions';
                }
                if (!$owned) {
                    $events[] = 'fallbacks';
                }
                CatalogCacheMetrics::record($redis, $scope, ...$events);
            }
            $data = $load();
            if ($owned && $redis !== null && $token !== null && $key !== null) {
                try {
                    $raw = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION, 64);
                    if (strlen($raw) <= 524288) {
                        $redis->eval(
                            "if redis.call('GET', KEYS[1]) == ARGV[1] and redis.call('GET', KEYS[3]) == ARGV[4] then return redis.call('SET', KEYS[2], ARGV[2], 'EX', ARGV[3]) end return false",
                            [$generationKey, $key, $lock, $token, $raw, (string) random_int(25, 30), $owner], 3
                        );
                    }
                } catch (\Throwable) {
                    $this->redis = null;
                }
            }
            return $data;
        } finally {
            if ($owned && $redis !== null && $lock !== null && $owner !== null) {
                $this->release($redis, $lock, $owner);
            }
        }
    }

    private function release(\Redis $redis, string $lock, string $owner): void
    {
        try {
            $redis->eval(
                "if redis.call('GET', KEYS[1]) == ARGV[1] then return redis.call('DEL', KEYS[1]) end return 0",
                [$lock, $owner], 1
            );
        } catch (\Throwable) {
            $this->redis = null;
        }
    }

    public function invalidate(string $scope): void
    {
        try {
            $redis = $this->connection();
            if (!$redis->set($this->generationKey($scope), bin2hex(random_bytes(16)))) {
                throw new \RuntimeException('Redis generation update failed');
            }
            CatalogCacheMetrics::record($redis, $scope, 'invalidations');
        } catch (\Throwable $e) {
            $this->redis = null;
            $this->logger->warning('Catalog listing cache invalidation unavailable', ['scope'=>$scope,'exception_class'=>$e::class]);
        }
    }
}
