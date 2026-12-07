<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

final readonly class TransportRegistry
{
    /** @param array<string, Transport> $transports */
    public function __construct(private array $transports)
    {
        foreach ($transports as $channel => $transport) {
            if ($channel === '' || !$transport instanceof Transport) {
                throw new \InvalidArgumentException('Invalid transport registration');
            }
        }
    }

    public function get(string $channel): Transport
    {
        return $this->transports[$channel] ?? throw new \LogicException('Notification transport not configured');
    }
}
