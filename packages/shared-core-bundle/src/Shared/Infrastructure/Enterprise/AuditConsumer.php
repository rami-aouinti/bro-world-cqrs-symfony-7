<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Enterprise;

use App\Shared\Contract\Enterprise\RecordChanged;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'enterprise_events')]
final readonly class AuditConsumer
{
    public function __construct(private Connection $db, private TransactionalInbox $inbox) {}

    public function __invoke(RecordChanged $event): void
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $event->occurredAt, new \DateTimeZone('UTC'));
        $invalid = [];
        if (!in_array($event->service,['cart','marketing','procurement','loyalty','support','fraud','recommendation','integration'],true)) $invalid[] = 'service';
        if (!Uuid::isValid($event->recordId)) $invalid[] = 'recordId';
        if ($event->version < 1) $invalid[] = 'version';
        if (!preg_match('/^[a-z_]{1,32}$/D',$event->status)) $invalid[] = 'status';
        if ($date === false || $date->format('Y-m-d\TH:i:s\Z') !== $event->occurredAt) $invalid[] = 'occurredAt';
        if ($event->eventId !== Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:enterprise:'.$event->service.':'.$event->recordId.':'.$event->version)->toString()) $invalid[] = 'eventId';
        if ($invalid !== []) {
            throw new UnrecoverableMessageHandlingException('Invalid enterprise audit event: '.implode(', ', $invalid));
        }
        $fingerprint = hash('sha256',json_encode($event,JSON_THROW_ON_ERROR));
        $this->inbox->process($event->eventId,$fingerprint,function () use ($event,$date): void {
            $this->db->insert('enterprise_audit_history',[
                'event_id'=>$event->eventId,'service'=>$event->service,'record_id'=>$event->recordId,
                'version'=>$event->version,'status'=>$event->status,'occurred_at'=>$date->format('Y-m-d H:i:s'),
            ]);
        });
    }
}
