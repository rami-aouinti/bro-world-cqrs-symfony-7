<?php
declare(strict_types=1);
namespace BroWorld\Core\Http;
use Ramsey\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class CorrelationSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['request', 256], KernelEvents::RESPONSE => 'response'];
    }
    public function request(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) { return; }
        $headers = $event->getRequest()->headers;
        $id = $headers->get('X-Correlation-ID');
        $headers->set('X-Correlation-ID', is_string($id) && Uuid::isValid($id) ? $id : Uuid::uuid4()->toString());
    }
    public function response(ResponseEvent $event): void
    {
        if ($event->isMainRequest()) {
            $event->getResponse()->headers->set('X-Correlation-ID', $event->getRequest()->headers->get('X-Correlation-ID'));
        }
    }
}
