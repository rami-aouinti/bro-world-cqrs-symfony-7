<?php
declare(strict_types=1);
namespace BroWorld\Core\Http;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final readonly class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private LoggerInterface $logger) {}
    public static function getSubscribedEvents(): array { return [KernelEvents::EXCEPTION => ['handle', -16]]; }
    public function handle(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) { return; }
        $e = $event->getThrowable();
        $code = match (true) {
            $e instanceof HttpExceptionInterface => $e->getStatusCode(),
            $e instanceof \InvalidArgumentException,
            $e instanceof \Symfony\Component\HttpFoundation\Exception\JsonException,
            $e instanceof \Symfony\Component\HttpFoundation\Exception\BadRequestException => 400,
            $e instanceof \Broadway\EventStore\Exception\DuplicatePlayheadException,
            is_a($e, 'App\Catalog\Domain\Exception\ProductStateConflict'),
            is_a($e, 'App\Inventory\Domain\Exception\StockConflict') => 409,
            $e instanceof \App\Shared\Domain\Exception\NotFoundException,
            $e instanceof \Broadway\Repository\AggregateNotFoundException => 404,
            default => 500,
        };
        $correlation = $event->getRequest()->headers->get('X-Correlation-ID');
        if ($code >= 500) {
            $this->logger->error('API request failed', ['exception_class' => $e::class, 'correlation_id' => $correlation]);
        }
        $event->setResponse(new JsonResponse([
            'error' => ['title' => $code >= 500 ? 'Internal Server Error' : 'Request rejected',
                'detail' => $code >= 500 ? 'An internal error occurred.' : $e->getMessage(),
                'status' => $code, 'correlation_id' => $correlation],
        ], $code, $e instanceof HttpExceptionInterface ? $e->getHeaders() : []));
    }
}
