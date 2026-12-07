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
        if (!$this->execution->claim($message)) {
            return;
        }

        try {
            foreach ($this->source->batches($message) as $batch) {
                $this->staging->stage($message, $batch);
            }
        } catch (\Throwable) {
            // Do not propagate provider exceptions that might contain credentials or payloads.
            if (!$this->execution->finish($message, false)) {
                throw new \RuntimeException('Synchronization failure state could not be persisted.');
            }
            return;
        }

        if (!$this->execution->finish($message, true)) {
            throw new \RuntimeException('Synchronization terminal state could not be persisted.');
        }
    }
}
