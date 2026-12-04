<?php
declare(strict_types=1);
namespace App\Procurement\Infrastructure;
use App\Shared\Contract\Enterprise\StockAvailabilityChanged;
use App\Shared\Infrastructure\Enterprise\TransactionalInbox;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'procurement_stock_signals')]
final readonly class StockSignalConsumer
{
    public function __construct(private Connection $db,private TransactionalInbox $inbox) {}
    public function __invoke(StockAvailabilityChanged $event): void
    {
        if (!Uuid::isValid($event->productId)||$event->version<0||$event->available<0||$event->available>1000000000) throw new UnrecoverableMessageHandlingException('Invalid stock signal');
        $product=strtolower($event->productId);
        $id=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:availability:'.$product.':'.$event->version)->toString();
        $this->inbox->process($id,hash('sha256',json_encode([$product,$event->version,$event->available,$event->closed],JSON_THROW_ON_ERROR)),function () use ($product,$event): void {
            $this->db->executeStatement('INSERT INTO procurement_stock_signal (product_id,version,available,closed,updated_at) VALUES (?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE available=IF(version<VALUES(version),VALUES(available),available),closed=IF(version<VALUES(version),VALUES(closed),closed),updated_at=IF(version<VALUES(version),UTC_TIMESTAMP(),updated_at),version=GREATEST(version,VALUES(version))',[$product,$event->version,$event->available,(int)$event->closed]);
        });
    }
}
