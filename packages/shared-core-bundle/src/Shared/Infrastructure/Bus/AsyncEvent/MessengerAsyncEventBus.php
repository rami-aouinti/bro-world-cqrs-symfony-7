<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus\AsyncEvent;

use App\Shared\Infrastructure\Bus\MessageBusExceptionTrait;
use Broadway\Domain\DomainMessage;
use BroWorld\Core\Tracing\CorrelationStamp;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

final class MessengerAsyncEventBus
{
    use MessageBusExceptionTrait;

    public function __construct(private readonly MessageBusInterface $messageBus, private readonly ?RequestStack $requestStack = null)
    {
    }

    /**
     * @throws Throwable
     */
    public function handle(DomainMessage $command): void
    {
        try {
            $id = $this->requestStack?->getCurrentRequest()?->headers->get('X-Correlation-ID');
            $stamps = [new AmqpStamp($command->getType())];
            if (is_string($id) && Uuid::isValid($id)) {
                $stamps[] = new CorrelationStamp($id);
            }
            $this->messageBus->dispatch($command, $stamps);
        } catch (HandlerFailedException $error) {
            $this->throwException($error);
        }
    }
}
