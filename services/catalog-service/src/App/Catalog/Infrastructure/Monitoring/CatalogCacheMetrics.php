<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\Monitoring;

use Symfony\Component\Cache\Adapter\RedisAdapter;

/** Fixed-cardinality, best-effort counters for listing cache requests. */
final class CatalogCacheMetrics
{
    public const KEY = 'catalog:listing:metrics:v1';
    public const SCOPES = ['sql', 'elastic'];
    public const EVENTS = ['hits', 'misses', 'contentions', 'fallbacks', 'invalidations'];
    private const TTL = 86400;

    public function __construct(private readonly string $redisDsn) {}

    /** Use the request's existing connection; never reconnect just to record telemetry. */
    public static function record(\Redis $redis, string $scope, string ...$events): void
    {
        if (!in_array($scope, self::SCOPES, true)) {
            return;
        }
        try {
            $fields = [];
            foreach (array_unique($events) as $event) {
                if (in_array($event, self::EVENTS, true)) {
                    $fields[] = $scope.':'.$event;
                }
            }
            if ($fields === []) {
                return;
            }
            $redis->eval(
                "for i=1,#ARGV-1 do redis.call('HINCRBY',KEYS[1],ARGV[i],1) end redis.call('EXPIRE',KEYS[1],ARGV[#ARGV]) return 1",
                [self::KEY, ...$fields, (string) self::TTL],
                1
            );
        } catch (\Throwable) {
            // Telemetry must not affect business responses.
        }
    }

    /** @return list<string> */
    public function prometheusLines(): array
    {
        try {
            $redis = RedisAdapter::createConnection($this->redisDsn, [
                'class' => \Redis::class, 'timeout' => 0.3, 'read_timeout' => 0.3,
            ]);
            if (!$redis instanceof \Redis) {
                throw new \RuntimeException('Expected native Redis client');
            }
            $values = $redis->hGetAll(self::KEY);
            if (!is_array($values)) {
                throw new \RuntimeException('Cannot read cache counters');
            }
            $lines = ['# TYPE catalog_cache_metrics_available gauge', 'catalog_cache_metrics_available 1'];
            foreach (self::EVENTS as $event) {
                $name = 'catalog_cache_'.$event.'_total';
                $lines[] = '# TYPE '.$name.' counter';
                foreach (self::SCOPES as $scope) {
                    $value = (string) ($values[$scope.':'.$event] ?? '0');
                    if (preg_match('/^[0-9]+$/D', $value)) {
                        $lines[] = $name.'{scope="'.$scope.'"} '.$value;
                    }
                }
            }
            return $lines;
        } catch (\Throwable) {
            return ['# TYPE catalog_cache_metrics_available gauge', 'catalog_cache_metrics_available 0'];
        }
    }
}
