<?php
declare(strict_types=1);
namespace App\Commerce\Application;
use App\Shared\Contract\Commerce\OrderPaid;
use App\Shared\Contract\Billing\OrderReadyForInvoicing;
use App\Shared\Contract\Reporting\CommerceReported;
use Doctrine\DBAL\Connection;
use BroWorld\Core\Tracing\OutboxTrace;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
final readonly class OrderIntegrationOutboxRelay
{
    public function __construct(private Connection $db,private SenderInterface $sender,private ?LoggerInterface $logger=null) {}
    public function publishOne():bool {
        $eventId=null;
        $start=hrtime(true);
        $success=false;
        try {
            $success=$this->db->transactional(function()use(&$eventId):bool {
                $row=$this->db->fetchAssociative("SELECT event_id,event_type,payload FROM order_integration_outbox WHERE published_at IS NULL ORDER BY created_at,event_id LIMIT 1 FOR UPDATE");
                if(!$row) return false;
                $eventId=(string)$row['event_id'];
                $payload=json_decode((string)$row['payload'],true,32,JSON_THROW_ON_ERROR);
                $type = (string) $row['event_type'];
                $message = match ($type) {
                    'order.paid.v1' => new OrderPaid((string) $payload['order_id'], (array) $payload['shipping_address'], (string) $payload['paid_at']),
                    \App\Shared\Contract\Commerce\OrderLoyaltyLinked::ROUTING_KEY => new \App\Shared\Contract\Commerce\OrderLoyaltyLinked($payload['order_id'],$payload['owner_hash'],$payload['currency']),
                    \App\Shared\Contract\Commerce\CustomerPurchaseRecorded::ROUTING_KEY => new \App\Shared\Contract\Commerce\CustomerPurchaseRecorded($payload['order_id'],$payload['owner_hash'],$payload['currency'],$payload['amount_minor'],$payload['created_at'],$payload['paid_at'],$payload['items']),
                    CommerceReported::ORDER => new CommerceReported(
                        $type, $payload['id'], $payload['occurred_at'], $payload['currency'],
                        $payload['amount_minor'], $payload['country'], $payload['lines'],
                    ),
                    OrderReadyForInvoicing::ROUTING_KEY => new OrderReadyForInvoicing((string) $payload['order_id'], (array) $payload['snapshot']),
                    default => throw new \RuntimeException('Unsupported integration event type'),
                };
                $this->sender->send(new Envelope($message, [
                    new AmqpStamp($type, AMQP_NOPARAM, ['delivery_mode' => 2, 'message_id' => $eventId]),
                ]));
                $this->db->executeStatement('UPDATE order_integration_outbox SET published_at=UTC_TIMESTAMP(6),attempts=attempts+1,last_error=NULL WHERE event_id=?',[$eventId]);
                return true;
            });
            return $success;
        } catch(\Throwable $e) {
            if($eventId!==null) { try{$this->db->executeStatement('UPDATE order_integration_outbox SET attempts=attempts+1,last_error=? WHERE event_id=? AND published_at IS NULL',[substr($e->getMessage(),0,255),$eventId]);}catch(\Throwable){} }
            throw $e;
        } finally {
            OutboxTrace::observe($this->logger,$eventId,'order.integration.publish',$start,$success);
        }
    }
}
