<?php
declare(strict_types=1);
namespace App\Shipping\Messaging;
use App\Shared\Contract\Commerce\OrderPaid;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'order_events')]
final readonly class OrderPaidHandler
{
    public function __construct(private Connection $db) {}
    public function __invoke(OrderPaid $event):void {
        if(!Uuid::isValid($event->orderId)) throw new \InvalidArgumentException('Invalid order identifier in OrderPaid event');
        $address=[];
        foreach(['name','address','city','postalCode','country'] as $field) {
            $value=$event->shippingAddress[$field]??null;
            if(!is_string($value)||trim($value)===''||mb_strlen($value)>200) throw new \InvalidArgumentException('Invalid shipping address in OrderPaid event');
            $address[$field]=trim($value);
        }
        try { $paidAt=(new \DateTimeImmutable($event->paidAt))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.u'); }
        catch(\Throwable) { throw new \InvalidArgumentException('Invalid OrderPaid timestamp'); }
        $orderId=strtolower($event->orderId);
        $shipmentId=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:shipment:'.$orderId)->toString();
        $now=gmdate('Y-m-d H:i:s.u');
        $this->db->executeStatement("INSERT INTO shipments(id,order_id,status,shipping_address,created_at,updated_at) VALUES(?,?,'preparing',?,?,?) ON DUPLICATE KEY UPDATE order_id=VALUES(order_id)",[$shipmentId,$orderId,json_encode($address,JSON_THROW_ON_ERROR),$now,$now]);
    }
}
