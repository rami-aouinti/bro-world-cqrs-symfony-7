<?php
declare(strict_types=1);
namespace App\Loyalty\Infrastructure;

use App\Payment\Messaging\PaymentEvent;
use App\Loyalty\Domain\PaymentMovement;
use App\Shared\Infrastructure\Enterprise\TransactionalInbox;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'loyalty_payment_movements')]
final readonly class PaymentMovementConsumer
{
    public function __construct(private Connection $db, private TransactionalInbox $inbox, private OrderPointsProjection $projection) {}

    public function __invoke(PaymentEvent $event): void
    {
        try {
            $movement=PaymentMovement::fromPayload($event->payload);
        } catch (\InvalidArgumentException $e) {
            throw new UnrecoverableMessageHandlingException('Invalid loyalty payment movement',0,$e);
        }
        $fact=[
            'event_id'=>$movement->eventId,
            'order_id'=>$movement->orderId,
            'aggregate_version'=>$movement->aggregateVersion,
            'status'=>$movement->status->value,
            'amount_minor'=>$movement->amountMinor,
            'currency'=>$movement->currency,
            'occurred_at'=>$movement->occurredAt->format('Y-m-d H:i:s'),
        ];
        $fingerprint=hash('sha256',json_encode($fact,JSON_THROW_ON_ERROR));
        $this->inbox->process($movement->eventId,$fingerprint,function () use ($fact): void {
            $this->projection->lock($fact['order_id']);
            $this->db->insert('loyalty_payment_movements',$fact);
            $this->projection->refresh($fact['order_id']);
        });
    }
}
