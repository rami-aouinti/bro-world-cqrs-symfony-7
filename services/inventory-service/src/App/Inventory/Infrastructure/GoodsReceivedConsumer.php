<?php
declare(strict_types=1);
namespace App\Inventory\Infrastructure;
use App\Inventory\Application\Command\StockCommand;
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Contract\Enterprise\GoodsReceived;
use App\Shared\Infrastructure\Enterprise\TransactionalInbox;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'inventory_procurement_receipts')]
final readonly class GoodsReceivedConsumer
{
    public function __construct(private TransactionalInbox $inbox,private CommandBusInterface $commands) {}
    public function __invoke(GoodsReceived $event): void
    {
        if (!Uuid::isValid($event->receiptId)||!Uuid::isValid($event->orderId)||!array_is_list($event->lines)||count($event->lines)<1||count($event->lines)>100) throw new UnrecoverableMessageHandlingException('Invalid goods receipt');
        $lines=[];
        foreach ($event->lines as $line) {
            if (!is_array($line)||!is_string($line['product_id']??null)||!Uuid::isValid($line['product_id'])||!is_int($line['quantity']??null)||$line['quantity']<1||$line['quantity']>999) throw new UnrecoverableMessageHandlingException('Invalid receipt line');
            $id=strtolower($line['product_id']);
            if (isset($lines[$id])) throw new UnrecoverableMessageHandlingException('Duplicate product');
            $lines[$id]=$line['quantity'];
        }
        ksort($lines);
        $this->inbox->process(strtolower($event->receiptId),hash('sha256',json_encode([strtolower($event->orderId),$lines],JSON_THROW_ON_ERROR)),function () use ($lines): void {
            foreach ($lines as $id=>$qty) $this->commands->handle(new StockCommand($id,'receive',$qty));
        });
    }
}
