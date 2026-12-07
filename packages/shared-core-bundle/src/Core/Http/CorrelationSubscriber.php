<?php
declare(strict_types=1);
namespace BroWorld\Core\Http;
use Ramsey\Uuid\Uuid;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class CorrelationSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly LoggerInterface $logger) {}

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['request', 256], KernelEvents::RESPONSE => 'response'];
    }
    public function request(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) { return; }
        $event->getRequest()->attributes->set('_bw_trace_start', hrtime(true));
        $headers = $event->getRequest()->headers;
        $id = $headers->get('X-Correlation-ID');
        $headers->set('X-Correlation-ID', is_string($id) && Uuid::isValid($id) ? $id : Uuid::uuid4()->toString());
    }
    public function response(ResponseEvent $event): void
    {
        if ($event->isMainRequest()) {
            $request = $event->getRequest();
            $id = $request->headers->get('X-Correlation-ID');
            $event->getResponse()->headers->set('X-Correlation-ID', $id);
            $start = $request->attributes->get('_bw_trace_start');
            if (is_int($start) && is_string($id) && Uuid::isValid($id) && !str_starts_with($request->getPathInfo(), '/health')) {
                try {
                    $this->logger->info('BW trace observation', [
                    'correlation_id' => $id,
                    'kind' => 'http',
                    'operation' => $request->getMethod(),
                    'duration_ms' => (hrtime(true) - $start) / 1e6,
                    'success' => $event->getResponse()->getStatusCode() < 400,
                    'status_code' => $event->getResponse()->getStatusCode(),
                    ]);
                } catch (\Throwable) {
                    // Preserve the HTTP response if telemetry fails.
                }
            }
        }
    }
}
