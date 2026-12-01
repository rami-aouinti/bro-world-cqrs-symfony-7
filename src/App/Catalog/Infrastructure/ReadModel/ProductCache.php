<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use Symfony\Component\Cache\Adapter\RedisAdapter;
use Psr\Log\LoggerInterface;

final class ProductCache
{
    private ?RedisAdapter $pool = null;
    public function __construct(private readonly string $redisDsn, private readonly LoggerInterface $logger) {}

    public function remember(string $id, int $version, callable $load): array
    {
        try {
            $pool = $this->pool ??= new RedisAdapter(RedisAdapter::createConnection($this->redisDsn, ['timeout' => 1, 'read_timeout' => 1]), 'catalog_details', 60);
            $item = $pool->getItem(hash('sha256', $id . ':' . $version));
            if ($item->isHit()) { return $item->get(); }
        } catch (\Throwable $e) {
            $this->logger->warning('Catalog cache unavailable', ['exception_class' => $e::class]);
            return $load();
        }
        $data = $load();
        // A concurrent update can change the version between the two SQL reads.
        if ((int) $data['version'] === $version) {
            try { $pool->save($item->set($data)); } catch (\Throwable) {}
        }
        return $data;
    }
}
