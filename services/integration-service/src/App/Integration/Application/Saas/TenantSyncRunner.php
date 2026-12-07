<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final readonly class TenantSyncRunner
{
    public function __construct(
        private TenantSyncExecutionStore $execution,
        private TenantSyncProductSource $source,
        private TenantProductStagingStore $staging,
    ) {}

    public function run(TenantSyncMessage $message): void
    {
        $token = $this->execution->claim($message);
        if ($token === null) {
            return;
        }

        try {
            foreach ($this->source->batches($message, $token) as $batch) {
                if (!$this->execution->heartbeat($message, $token)) return;
                $this->staging->stage($message, $batch, $token);
                if (!$this->execution->heartbeat($message, $token)) return;
            }
        } catch (\Throwable) {
            // Do not propagate provider exceptions that might contain credentials or payloads.
            if (!$this->execution->finish($message, false, $token)) {
                throw new \RuntimeException('Synchronization failure state could not be persisted.');
            }
            return;
        }

        if (!$this->execution->heartbeat($message, $token)) return;
        if (!$this->execution->finish($message, true, $token)) {
            throw new \RuntimeException('Synchronization terminal state could not be persisted.');
        }
    }
}
