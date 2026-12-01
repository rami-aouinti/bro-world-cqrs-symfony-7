<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Bus;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\{MiddlewareInterface, StackInterface};
final class BusTimingMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly LoggerInterface $logger) {}
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $start = hrtime(true);
        $success = false;
        try {
            $result = $stack->next()->handle($envelope, $stack);
            $success = true;
            return $result;
        } finally {
            $this->logger->info('CQRS bus execution', ['message_class'=>$envelope->getMessage()::class,'duration_ms'=>(hrtime(true)-$start)/1e6,'success'=>$success]);
        }
    }
}
