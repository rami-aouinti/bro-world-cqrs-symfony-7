<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsNotification;
use Psr\Log\LoggerInterface;

final readonly class SandboxSmsProvider implements SmsProvider
{
    public function __construct(private LoggerInterface $logger) {}

    public function send(SmsNotification $notification, string $id): void
    {
        $this->logger->info('Sandbox SMS accepted; no external delivery', ['id'=>$id]);
    }
}
