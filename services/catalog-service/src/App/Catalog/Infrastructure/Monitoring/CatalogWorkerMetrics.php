<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\Monitoring;

use Symfony\Component\Cache\Adapter\RedisAdapter;

/** Best-effort, bounded-cardinality telemetry; Redis eviction may reset counters. */
final class CatalogWorkerMetrics
{
    private ?\Redis $redis = null;
    private int $retryAfter = 0;
    private const WORKERS = ['media', 'export'];
    private const FIELDS = ['heartbeat', 'memory_bytes', 'backoff_seconds', 'attempts_total', 'batches_total', 'technical_errors_total', 'duration_seconds_total', 'permanent_job_failures_total', 'technical_job_failures_total', 'lease_losses_total'];

    public function __construct(private readonly string $redisDsn) {}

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

    public function observe(string $worker, int $attempts, float $duration, int $backoff, bool $error = false): void
    {
        if (!in_array($worker, self::WORKERS, true) || time() < $this->retryAfter) {
            return;
        }
        try {
            $key = 'catalog:worker:metrics:v1:'.$worker;
            $redis = $this->connection();
            $redis->multi(\Redis::PIPELINE);
            $redis->hMSet($key, [
                'heartbeat' => time(),
                'memory_bytes' => memory_get_usage(true),
                'backoff_seconds' => $backoff,
            ]);
            if ($attempts > 0) {
                $redis->hIncrBy($key, 'attempts_total', $attempts);
                $redis->hIncrBy($key, 'batches_total', 1);
                $redis->hIncrByFloat($key, 'duration_seconds_total', $duration);
            }
            if ($error) {
                $redis->hIncrBy($key, 'technical_errors_total', 1);
            }
            $redis->expire($key, 86400);
            $redis->exec();
        } catch (\Throwable) {
            $this->redis = null;
            $this->retryAfter = time() + 30;
        }
    }

    public function jobFailure(string $worker, string $kind): void
    {
        $field = match ($kind) {
            'permanent' => 'permanent_job_failures_total',
            'technical' => 'technical_job_failures_total',
            'lease_lost' => 'lease_losses_total',
            default => null,
        };
        if ($field === null || !in_array($worker, self::WORKERS, true) || time() < $this->retryAfter) {
            return;
        }
        try {
            $redis = $this->connection();
            $key = 'catalog:worker:metrics:v1:'.$worker;
            $redis->eval(
                "redis.call('HINCRBY',KEYS[1],ARGV[1],1) redis.call('EXPIRE',KEYS[1],86400) return 1",
                [$key, $field], 1
            );
        } catch (\Throwable) {
            $this->redis = null;
            $this->retryAfter = time() + 30;
        }
    }

    /** @return list<string> */
    public function prometheusLines(): array
    {
        try {
            $values = [];
            foreach (self::WORKERS as $worker) {
                $values[$worker] = $this->connection()->hGetAll('catalog:worker:metrics:v1:'.$worker);
                if (!is_array($values[$worker])) {
                    throw new \RuntimeException('Worker telemetry read failed');
                }
            }
            $lines = ['# TYPE catalog_worker_metrics_available gauge', 'catalog_worker_metrics_available 1'];
            foreach (self::FIELDS as $field) {
                $name = 'catalog_worker_'.$field;
                $lines[] = '# TYPE '.$name.' '.(str_ends_with($field, '_total') ? 'counter' : 'gauge');
                foreach ($values as $worker => $fields) {
                    if (is_array($fields) && (isset($fields['heartbeat']) || (str_ends_with($field, '_total') && isset($fields[$field])))) {
                        $value = $fields[$field] ?? 0;
                        if (is_numeric($value) && is_finite((float) $value) && (float) $value >= 0) {
                            $lines[] = $name.'{worker="'.$worker.'"} '.$value;
                        }
                    }
                }
            }
            return $lines;
        } catch (\Throwable) {
            return ['# TYPE catalog_worker_metrics_available gauge', 'catalog_worker_metrics_available 0'];
        }
    }
}
