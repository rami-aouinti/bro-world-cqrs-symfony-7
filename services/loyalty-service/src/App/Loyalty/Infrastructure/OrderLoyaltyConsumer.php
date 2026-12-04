<?php
declare(strict_types=1);
namespace App\Loyalty\Infrastructure;
use App\Shared\Contract\Commerce\OrderLoyaltyLinked;
use App\Shared\Infrastructure\Enterprise\TransactionalInbox;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'loyalty_order_links')]
final readonly class OrderLoyaltyConsumer
{
    public function __construct(private TransactionalInbox $inbox,private OrderPointsProjection $projection) {}
    public function __invoke(OrderLoyaltyLinked $event): void
    {
        if (!Uuid::isValid($event->orderId) || !preg_match('/^[a-f0-9]{64}$/D',$event->ownerHash) || !in_array($event->currency,['EUR','GBP','USD'],true)) {
            throw new UnrecoverableMessageHandlingException('Invalid loyalty order association');
        }
        $order=strtolower($event->orderId);
        $id=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:order:'.$order.':loyalty-linked')->toString();
        $this->inbox->process($id,hash('sha256',json_encode([$order,$event->ownerHash,$event->currency],JSON_THROW_ON_ERROR)),function () use ($order,$event): void {
            $this->projection->link($order,$event->ownerHash,$event->currency);
        });
    }
}
