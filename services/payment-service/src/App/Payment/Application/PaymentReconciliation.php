<?php
declare(strict_types=1);
namespace App\Payment\Application;
use App\Payment\Domain\PaymentAggregate;
use Doctrine\DBAL\Connection;
final readonly class PaymentReconciliation
{
    public function __construct(private Connection $db) {}
    public function inspect(int $limit=100, string $after=''): array
    {
        if ($limit<1||$limit>1000) throw new \InvalidArgumentException('Invalid limit');
        $rows=$this->db->fetchAllAssociative('SELECT * FROM shop_payments WHERE order_id>? ORDER BY order_id LIMIT '.$limit,[$after]);
        $issues=[];
        foreach ($rows as $row) {
            $id=$row['order_id'];
            try {
                $events=array_map(static fn(array $e):array=>['type'=>$e['event_type'],'amount'=>(int)$e['amount'],'version'=>(int)$e['version']],$this->db->fetchAllAssociative('SELECT event_type,amount,version FROM payment_events WHERE order_id=? ORDER BY version',[$id]));
                $a=PaymentAggregate::reconstitute((int)$row['cents'],$events);
                if ($a->status()!==$row['status']||$a->version()!==(int)$row['version']||$a->captured()!==(int)$row['captured_cents']||$a->refunded()!==(int)$row['refunded_cents']) $issues[]=['order_id'=>$id,'reason'=>'projection_mismatch'];
            } catch (\DomainException|\UnexpectedValueException|\InvalidArgumentException) {$issues[]=['order_id'=>$id,'reason'=>'invalid_history'];}
        }
        return ['checked'=>count($rows),'issues'=>$issues,'next_cursor'=>count($rows)===$limit?$rows[array_key_last($rows)]['order_id']:null];
    }
}
