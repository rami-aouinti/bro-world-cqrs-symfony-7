<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(fromTransport: 'saas_tenant_sync', bus: 'messenger.bus.event.async')]
final readonly class TenantSyncMessageHandler
{
    public function __construct(private TenantSyncRunner $runner, private bool $enabled) {}

    public function __invoke(TenantSyncMessage $message): void
    {
        if (!$this->enabled) {
            throw new \RuntimeException('Tenant synchronization is disabled.');
        }
        $this->runner->run($message);
    }
}
