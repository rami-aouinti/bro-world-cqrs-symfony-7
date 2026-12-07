<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Bus;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\{MiddlewareInterface, StackInterface};
final class BusTimingMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly LoggerInterface $logger, private readonly ?RequestStack $requestStack = null) {}
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $start = hrtime(true);
        $success = false;
        try {
            $result = $stack->next()->handle($envelope, $stack);
            $success = true;
            return $result;
        } finally {
            $context = ['message_class'=>$envelope->getMessage()::class,'duration_ms'=>(hrtime(true)-$start)/1e6,'success'=>$success];
            try {
                $this->logger->info('CQRS bus execution', $context);
            $id = $this->requestStack?->getCurrentRequest()?->headers->get('X-Correlation-ID');
            if (is_string($id) && Uuid::isValid($id)) {
                $this->logger->info('BW trace observation', [
                    'correlation_id'=>$id, 'kind'=>'cqrs', 'operation'=>$context['message_class'],
                    'duration_ms'=>$context['duration_ms'], 'success'=>$success,
                ]);
            }
            } catch (\Throwable) {
                // Preserve the original handler outcome.
            }
        }
    }
}
