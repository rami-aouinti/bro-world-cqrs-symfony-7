<?php
declare(strict_types=1);
namespace App\Support\Infrastructure;
use App\Shared\Contract\Enterprise\ReturnRequested;
use App\Shared\Infrastructure\Enterprise\TransactionalInbox;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'support_return_requests')]
final readonly class ReturnRequestedConsumer
{
    public function __construct(private Connection $db,private TransactionalInbox $inbox) {}
    public function __invoke(ReturnRequested $event): void
    {
        if (!Uuid::isValid($event->returnId)||!Uuid::isValid($event->orderId)||!preg_match('/^[a-f0-9]{64}$/D',$event->ownerHash)) throw new UnrecoverableMessageHandlingException('Invalid return request');
        $id=strtolower($event->returnId);
        $fact=['return_id'=>$id,'order_id'=>strtolower($event->orderId),'owner_hash'=>$event->ownerHash];
        $this->inbox->process($id,hash('sha256',json_encode($fact,JSON_THROW_ON_ERROR)),function () use ($fact): void {
            $this->db->insert('support_return_cases',$fact+['status'=>'open','created_at'=>gmdate('Y-m-d H:i:s')]);
        });
    }
}
