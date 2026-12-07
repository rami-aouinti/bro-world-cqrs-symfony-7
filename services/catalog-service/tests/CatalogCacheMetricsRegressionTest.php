<?php
declare(strict_types=1);

namespace Tests;

use App\Catalog\Infrastructure\Monitoring\CatalogCacheMetrics;
use App\Catalog\Infrastructure\ReadModel\ProductListingCache;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\RedisAdapter;

/** Opt-in: use a dedicated, disposable Redis instance, never production Redis. */
final class CatalogCacheMetricsRegressionTest extends TestCase
{
    private \Redis $redis;
    private string $dsn;

    protected function setUp(): void
    {
        $dsn = getenv('CATALOG_TEST_REDIS_DSN');
        if (!$dsn || !class_exists(\Redis::class)) {
            self::markTestSkipped('Set CATALOG_TEST_REDIS_DSN to isolated Redis');
        }
        $this->dsn = $dsn;
        $client = RedisAdapter::createConnection($dsn, ['class' => \Redis::class]);
        self::assertInstanceOf(\Redis::class, $client);
        $this->redis = $client;
    }

    private function counter(string $field): int
    {
        return (int) $this->redis->hGet(CatalogCacheMetrics::KEY, $field);
    }

    public function testFixedLabelsAndEventDeduplication(): void
    {
        $before = $this->counter('sql:hits');
        CatalogCacheMetrics::record($this->redis, 'sql', 'hits', 'hits', 'unknown');
        CatalogCacheMetrics::record($this->redis, 'unexpected-scope', 'hits');

        self::assertSame($before + 1, $this->counter('sql:hits'));
        self::assertFalse($this->redis->hExists(CatalogCacheMetrics::KEY, 'sql:unknown'));
        self::assertFalse($this->redis->hExists(CatalogCacheMetrics::KEY, 'unexpected-scope:hits'));
        self::assertGreaterThan(0, $this->redis->ttl(CatalogCacheMetrics::KEY));

        $lines = (new CatalogCacheMetrics($this->dsn))->prometheusLines();
        self::assertContains('catalog_cache_metrics_available 1', $lines);
        self::assertContains('# TYPE catalog_cache_hits_total counter', $lines);
        self::assertContains('catalog_cache_hits_total{scope="sql"} '.($before + 1), $lines);
    }

    public function testMissHitAndInvalidationCounters(): void
    {
        $cache = new ProductListingCache($this->dsn, new NullLogger());
        $criteria = ['regression' => bin2hex(random_bytes(16))];
        $misses = $this->counter('sql:misses');
        $hits = $this->counter('sql:hits');
        $invalidations = $this->counter('sql:invalidations');
        $cache->invalidate('sql');
        $calls = 0;
        $loader = static function () use (&$calls): array {
            return ['total' => ++$calls];
        };

        self::assertSame(['total' => 1], $cache->remember('sql', $criteria, $loader));
        self::assertSame(['total' => 1], $cache->remember('sql', $criteria, $loader));
        self::assertSame($misses + 1, $this->counter('sql:misses'));
        self::assertSame($hits + 1, $this->counter('sql:hits'));
        self::assertSame($invalidations + 1, $this->counter('sql:invalidations'));
    }
}
