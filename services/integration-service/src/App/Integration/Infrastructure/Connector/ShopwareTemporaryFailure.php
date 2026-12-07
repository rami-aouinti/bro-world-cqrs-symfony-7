<?php
declare(strict_types=1);

namespace App\Integration\Infrastructure\Connector;

final class ShopwareTemporaryFailure extends \RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        if (!in_array($reason,['network_unavailable','provider_throttled','provider_unavailable'],true)) {
            throw new \InvalidArgumentException('Invalid temporary failure reason.');
        }
        parent::__construct('Temporary Shopware failure.');
    }
}
