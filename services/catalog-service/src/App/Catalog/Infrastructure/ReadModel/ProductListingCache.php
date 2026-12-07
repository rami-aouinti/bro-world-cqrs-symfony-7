<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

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

    public function remember(string $scope, array $criteria, callable $load): array
    {
        $redis = null;
        $token = null;
        $key = null;
        $generationKey = $this->generationKey($scope);
        try {
            $redis = $this->connection();
            $token = $this->generation($redis, $generationKey);
            if ($token !== null) {
                $key = self::PREFIX.'data:'.hash('sha256', serialize([$scope, $token, $criteria]));
                // Read the value only while the generation is still current.
                $raw = $redis->eval(
                    "if redis.call('GET', KEYS[1]) == ARGV[1] then return redis.call('GET', KEYS[2]) end return false",
                    [$generationKey, $key, $token], 2
                );
                if (is_string($raw)) {
                    $cached = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
                    if (is_array($cached)) {
                        return $cached;
                    }
                }
            }
        } catch (\Throwable) {
            $redis = null;
            $this->redis = null;
        }

        // A failed loader must propagate, not be retried as a cache failure.
        $data = $load();
        if ($redis !== null && $token !== null && $key !== null) {
            try {
                $raw = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION, 64);
                if (strlen($raw) <= 524288) {
                    // Atomic compare-and-publish prevents writes into invalidated generations.
                    $redis->eval(
                        "if redis.call('GET', KEYS[1]) == ARGV[1] then return redis.call('SET', KEYS[2], ARGV[2], 'EX', ARGV[3]) end return false",
                        [$generationKey, $key, $token, $raw, (string) random_int(25, 30)], 2
                    );
                }
            } catch (\Throwable) {
                $this->redis = null;
            }
        }
        return $data;
    }

    public function invalidate(string $scope): void
    {
        try {
            if (!$this->connection()->set($this->generationKey($scope), bin2hex(random_bytes(16)))) {
                throw new \RuntimeException('Redis generation update failed');
            }
        } catch (\Throwable $e) {
            $this->redis = null;
            $this->logger->warning('Catalog listing cache invalidation unavailable', ['scope'=>$scope,'exception_class'=>$e::class]);
        }
    }
}
