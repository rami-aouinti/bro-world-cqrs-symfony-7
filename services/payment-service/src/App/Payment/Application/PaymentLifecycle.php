<?php
declare(strict_types=1);

namespace App\Payment\Application;

use App\Payment\Domain\PaymentAggregate;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class PaymentLifecycle
{
    public function __construct(private Connection $db) {}

    public function execute(string $id, string $operation, string $action, int $amount = 0): array
    {
        if (!Uuid::isValid($id) || !Uuid::isValid($operation)
            || !in_array($action, ['capture','cancel','refund'], true)
            || ($action === 'refund' ? $amount < 1 : $amount !== 0)) {
            throw new \InvalidArgumentException('Invalid operation');
        }
        $id = strtolower($id);
        $operation = strtolower($operation);
        return $this->db->transactional(function () use ($id,$operation,$action,$amount): array {
            $row = $this->db->fetchAssociative('SELECT * FROM shop_payments WHERE order_id=? FOR UPDATE', [$id]);
            if (!$row) throw new \OutOfBoundsException('Payment not found');
            $old = $this->db->fetchAssociative('SELECT * FROM payment_operations WHERE order_id=? AND operation_id=?', [$id,$operation]);
            if ($old) {
                if ($old['action'] !== $action || (int)$old['amount'] !== $amount) throw new \DomainException('Operation conflict');
                return json_decode($old['response'], true, 512, JSON_THROW_ON_ERROR);
            }
            $history = array_map(static fn(array $e): array => ['type'=>$e['event_type'],'amount'=>(int)$e['amount'],'version'=>(int)$e['version']],
                $this->db->fetchAllAssociative('SELECT * FROM payment_events WHERE order_id=? ORDER BY version', [$id]));
            $aggregate = PaymentAggregate::reconstitute((int)$row['cents'], $history);
            if ($aggregate->version() !== (int)$row['version'] || $aggregate->status() !== $row['status']
                || $aggregate->captured() !== (int)$row['captured_cents'] || $aggregate->refunded() !== (int)$row['refunded_cents']) {
                throw new \UnexpectedValueException('Payment projection inconsistent');
            }
            match ($action) {
                'capture' => $aggregate->capture(),
                'cancel' => $aggregate->cancel(),
                'refund' => $aggregate->refund($amount),
            };
            foreach ($aggregate->events() as $event) {
                $now = gmdate('Y-m-d H:i:s');
                $this->db->insert('payment_events',['order_id'=>$id,'version'=>$event['version'],'event_type'=>$event['type'],'amount'=>$event['amount'],'occurred_at'=>$now]);
                $eventId = Uuid::uuid5(Uuid::NAMESPACE_URL,'payment:'.$id.':'.$event['version'])->toString();
                $this->db->insert('payment_outbox',['event_id'=>$eventId,'order_id'=>$id,'event_type'=>'payment.'.$event['type'].'.v1','payload'=>json_encode(['event_id'=>$eventId,'order_id'=>$id,'cents'=>$event['amount'],'currency'=>$row['currency'],'status'=>$event['type'],'aggregate_version'=>$event['version'],'version'=>1,'occurred_at'=>str_replace(' ','T',$now).'Z'],JSON_THROW_ON_ERROR),'created_at'=>$now]);
            }
            $result = ['order_id'=>$id,'status'=>$aggregate->status(),'captured_cents'=>$aggregate->captured(),'refunded_cents'=>$aggregate->refunded(),'version'=>$aggregate->version()];
            $this->db->update('shop_payments',array_diff_key($result,['order_id'=>true]),['order_id'=>$id]);
            $this->db->insert('payment_operations',['order_id'=>$id,'operation_id'=>$operation,'action'=>$action,'amount'=>$amount,'response'=>json_encode($result,JSON_THROW_ON_ERROR)]);
            return $result;
        });
    }
}
