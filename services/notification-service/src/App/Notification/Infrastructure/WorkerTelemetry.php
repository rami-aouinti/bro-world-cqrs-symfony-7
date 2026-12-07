<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use Symfony\Component\Cache\Adapter\RedisAdapter;

/** Best effort telemetry for the delivery loop, independent of delivery persistence. */
final class WorkerTelemetry
{
    private ?\Redis $redis = null;
    private int $retryAfter = 0;
    private const PREFIX = 'notification:worker:v1:';

    public function __construct(private readonly string $redisDsn)
    {
    }

    private function connection(): \Redis
    {
        if ($this->redis === null) {
            $client = RedisAdapter::createConnection($this->redisDsn, [
                'class'=>\Redis::class, 'timeout'=>0.3, 'read_timeout'=>0.3,
            ]);
            if (!$client instanceof \Redis) {
                throw new \RuntimeException('Expected native Redis');
            }
            $this->redis = $client;
        }
        return $this->redis;
    }

    public function observe(string $state, int $handled = 0, bool $error = false): void
    {
        if (time() < $this->retryAfter || !in_array($state, ['idle','busy','stopped'], true)) {
            return;
        }
        try {
            $redis = $this->connection();
            $identity = hash('sha256', (gethostname() ?: 'unknown').':'.getmypid());
            $key = self::PREFIX.$identity;
            // Atomic update; index is pruned by expiry time, not by scanning Redis.
            $result = $redis->eval(
                "redis.call('SET',KEYS[1],ARGV[1],'EX',180)
                 redis.call('ZADD',KEYS[2],ARGV[2],KEYS[1])
                 redis.call('ZREMRANGEBYSCORE',KEYS[2],'-inf',ARGV[3])
                 redis.call('EXPIRE',KEYS[2],86400)
                 if tonumber(ARGV[4]) > 0 then redis.call('HINCRBY',KEYS[3],'handled',ARGV[4]) end
                 if ARGV[5]=='1' then redis.call('HINCRBY',KEYS[3],'errors',1) end
                 return 1",
                [$key,self::PREFIX.'index',self::PREFIX.'totals',
                    json_encode(['state'=>$state,'at'=>time(),'memory'=>memory_get_usage(true)],JSON_THROW_ON_ERROR),
                    time()+180,time(),max(0,$handled),$error?'1':'0'],3
            );
            if ($result !== 1) {
                throw new \RuntimeException('Telemetry write failed');
            }
        } catch (\Throwable) {
            $this->redis = null;
            $this->retryAfter = time()+30;
        }
    }

    /** @return list<string> */
    public function prometheusLines(): array
    {
        try {
            $redis = $this->connection();
            $keys = $redis->zRangeByScore(self::PREFIX.'index', (string)time(), '+inf', ['limit'=>[0,256]]);
            if (!is_array($keys) || count($keys) >= 256) {
                throw new \RuntimeException('Telemetry index unavailable or exceeds limit');
            }
            $values = $keys === [] ? [] : $redis->mGet($keys);
            $totals = $redis->hGetAll(self::PREFIX.'totals');
            if (!is_array($values) || !is_array($totals)) {
                throw new \RuntimeException('Telemetry read failed');
            }
            return self::format($values,$totals,time());
        } catch (\Throwable) {
            return ['# TYPE notification_worker_metrics_available gauge','notification_worker_metrics_available 0'];
        }
    }

    /** @return list<string> */
    public static function format(array $values, array $totals, int $now): array
    {
        $states = ['idle'=>0,'busy'=>0,'stopped'=>0,'stale'=>0];
        $memory = 0;
        foreach ($values as $value) {
            $row = is_string($value) ? json_decode($value,true) : null;
            if (!is_array($row) || !isset($row['state'],$row['at'],$row['memory']) ||
                !is_string($row['state']) || !isset($states[$row['state']]) ||
                !is_int($row['at']) || !is_int($row['memory'])) {
                continue;
            }
            $state = $row['state'];
            if ($state !== 'stopped' && $now-$row['at'] > 120) {
                $state = 'stale';
            }
            ++$states[$state];
            if (in_array($state,['idle','busy'],true)) {
                $memory += max(0,$row['memory']);
            }
        }
        $lines = ['# TYPE notification_worker_metrics_available gauge','notification_worker_metrics_available 1',
            '# TYPE notification_workers gauge'];
        foreach ($states as $state=>$count) {
            $lines[] = sprintf('notification_workers{state="%s"} %d',$state,$count);
        }
        $lines[] = '# TYPE notification_worker_memory_bytes gauge';
        $lines[] = 'notification_worker_memory_bytes '.$memory;
        foreach (['handled','errors'] as $field) {
            $name = 'notification_worker_'.$field.'_total';
            $lines[] = '# TYPE '.$name.' counter';
            $lines[] = $name.' '.max(0,(int)($totals[$field]??0));
        }
        return $lines;
    }
}
