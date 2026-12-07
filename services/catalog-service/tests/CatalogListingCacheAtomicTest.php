<?php
declare(strict_types=1);

namespace Tests;

use App\Catalog\Infrastructure\ReadModel\ProductListingCache;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\RedisAdapter;

/** Opt-in integration tests against an isolated test Redis instance. */
final class CatalogListingCacheAtomicTest extends TestCase
{
    private \Redis $redis;
    private ProductListingCache $cache;
    private string $scope;

    protected function setUp(): void
    {
        $dsn = getenv('CATALOG_TEST_REDIS_DSN');
        if (!$dsn || !class_exists(\Redis::class)) {
            self::markTestSkipped('Set CATALOG_TEST_REDIS_DSN to an isolated test Redis');
        }
        $this->redis = RedisAdapter::createConnection($dsn, ['class' => \Redis::class]);
        $this->cache = new ProductListingCache($dsn, new NullLogger());
        $this->scope = 'test-'.bin2hex(random_bytes(16));
    }

    private function generationKey(): string
    {
        return 'catalog:listing:v3:generation:'.hash('sha256', $this->scope);
    }

    protected function tearDown(): void
    {
        if (isset($this->redis, $this->scope)) {
            $this->redis->del($this->generationKey());
        }
    }

    public function testColdCacheInitializesAndSecondReadHits(): void
    {
        $calls = 0;
        $loader = static function () use (&$calls): array {
            return ['total' => ++$calls, 'items' => []];
        };
        self::assertSame($this->cache->remember($this->scope, [], $loader), $this->cache->remember($this->scope, [], $loader));
        self::assertSame(1, $calls);
    }

    public function testEvictionCannotResurrectOldGeneration(): void
    {
        self::assertSame(['total' => 1], $this->cache->remember($this->scope, [], static fn (): array => ['total' => 1]));
        $this->redis->del($this->generationKey());
        self::assertSame(['total' => 2], $this->cache->remember($this->scope, [], static fn (): array => ['total' => 2]));
    }

    public function testInvalidationDuringLoadDoesNotPublishStaleResult(): void
    {
        $this->cache->remember($this->scope, [], function (): array {
            $this->cache->invalidate($this->scope);
            return ['total' => 1];
        });
        self::assertSame(['total' => 2], $this->cache->remember($this->scope, [], static fn (): array => ['total' => 2]));
    }

    public function testOversizedResponseIsNotCached(): void
    {
        $this->cache->remember($this->scope, [], static fn (): array => ['data' => str_repeat('x', 524289)]);
        self::assertSame(['total' => 2], $this->cache->remember($this->scope, [], static fn (): array => ['total' => 2]));
    }

    public function testLoaderFailurePropagatesOnce(): void
    {
        $calls = 0;
        try {
            $this->cache->remember($this->scope, [], static function () use (&$calls): array {
                ++$calls;
                throw new \RuntimeException('loader failed');
            });
            self::fail('Expected loader failure');
        } catch (\RuntimeException $error) {
            self::assertSame('loader failed', $error->getMessage());
            self::assertSame(1, $calls);
        }
    }
    public function testContendedLockFallsBackWithoutPublishing(): void
    {
        $token = bin2hex(random_bytes(16));
        $this->redis->set($this->generationKey(), $token);
        $key = 'catalog:listing:v3:data:'.hash('sha256', serialize([$this->scope, $token, []]));
        $lock = $key.':lock';
        $this->redis->set($lock, 'other-owner', ['px' => 5000]);
        try {
            self::assertSame(['total' => 3], $this->cache->remember($this->scope, [], static fn (): array => ['total' => 3]));
            self::assertFalse($this->redis->get($key));
            self::assertSame('other-owner', $this->redis->get($lock));
        } finally {
            $this->redis->del($lock, $key);
        }
    }

    public function testLostLockCannotPublishOrDeleteReplacement(): void
    {
        $token = bin2hex(random_bytes(16));
        $this->redis->set($this->generationKey(), $token);
        $key = 'catalog:listing:v3:data:'.hash('sha256', serialize([$this->scope, $token, []]));
        $lock = $key.':lock';
        try {
            $this->cache->remember($this->scope, [], function () use ($lock): array {
                $this->redis->set($lock, 'replacement-owner', ['px' => 5000]);
                return ['total' => 1];
            });
            self::assertFalse($this->redis->get($key));
            self::assertSame('replacement-owner', $this->redis->get($lock));
        } finally {
            $this->redis->del($lock, $key);
        }
    }

}
