<?php
declare(strict_types=1);
namespace App\Payment\Messaging;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'payment_events')]
final readonly class PaymentInboxHandler
{
    public function __construct(private Connection $db) {}
    public function __invoke(PaymentEvent $event): void
    {
        $p=$event->payload;
        try { EventValidator::validate($p); }
        catch (\InvalidArgumentException $e) { throw new UnrecoverableMessageHandlingException('Invalid payment event',0,$e); }
        $this->db->transactional(function () use ($p): void {
            $this->db->executeStatement('INSERT INTO order_payment_inbox(event_id,order_id,aggregate_version,payload,received_at) VALUES(?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE event_id=event_id',[$p['event_id'],$p['order_id'],$p['aggregate_version'],json_encode($p,JSON_THROW_ON_ERROR)]);
            $stored=$this->db->fetchOne('SELECT payload FROM order_payment_inbox WHERE event_id=?',[$p['event_id']]);
            if (json_decode((string)$stored,true,512,JSON_THROW_ON_ERROR) != $p) throw new UnrecoverableMessageHandlingException('Conflicting event ID');
        });
    }
}
