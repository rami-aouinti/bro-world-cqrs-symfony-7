<?php
declare(strict_types=1);
namespace App\Procurement\Application;
use App\Procurement\Domain\PurchaseOrder;
use App\Procurement\Domain\ReceiptLines;
use App\Procurement\Infrastructure\RecordRepository;
use Doctrine\DBAL\Connection;

final readonly class ReceiveGoods
{
    public function __construct(private Connection $db,private RecordRepository $records) {}
    public function receive(string $orderId,string $receiptId,array $lines,string $actor): array
    {
        $orderId=PurchaseOrder::uuid($orderId);
        $receiptId=PurchaseOrder::uuid($receiptId);
        $normalized=ReceiptLines::normalize($lines);
        $hash=hash('sha256',json_encode([$orderId,$normalized],JSON_THROW_ON_ERROR));
        return $this->db->transactional(function () use ($orderId,$receiptId,$normalized,$hash,$actor): array {
            $order=$this->db->fetchAssociative('SELECT * FROM procurement_records WHERE id=? FOR UPDATE',[$orderId]);
            if ($order===false) throw new \DomainException('Purchase order not found');
            $existing=$this->db->fetchAssociative('SELECT request_hash FROM procurement_receipts WHERE id=?',[$receiptId]);
            if ($existing!==false) {
                if ($existing['request_hash']!==$hash) throw new \DomainException('Receipt conflict');
                return ['receipt_id'=>$receiptId,'order_id'=>$orderId,'status'=>$order['status']];
            }
            if ($order['status']!=='ordered') throw new \DomainException('Purchase order is not open for receiving');
            $expected=[];
            foreach (json_decode($order['payload'],true,32,JSON_THROW_ON_ERROR)['items'] as $line) $expected[$line['product_id']]=$line['quantity'];
            $totals=[];
            foreach ($this->db->fetchAllAssociative('SELECT product_id,SUM(quantity) AS quantity FROM procurement_receipt_lines WHERE order_id=? GROUP BY product_id',[$orderId]) as $row) $totals[$row['product_id']]=(int)$row['quantity'];
            foreach ($normalized as $product=>$qty) {
                if (!isset($expected[$product])||($totals[$product]??0)+$qty>$expected[$product]) throw new \DomainException('Receipt exceeds ordered quantity');
                $totals[$product]=($totals[$product]??0)+$qty;
            }
            $this->db->insert('procurement_receipts',['id'=>$receiptId,'order_id'=>$orderId,'request_hash'=>$hash,'created_at'=>gmdate('Y-m-d H:i:s')]);
            $payload=[];
            foreach ($normalized as $product=>$qty) {
                $this->db->insert('procurement_receipt_lines',['receipt_id'=>$receiptId,'order_id'=>$orderId,'product_id'=>$product,'quantity'=>$qty]);
                $payload[]=['product_id'=>$product,'quantity'=>$qty];
            }
            $this->db->insert('procurement_receipt_outbox',['receipt_id'=>$receiptId,'order_id'=>$orderId,'payload'=>json_encode($payload,JSON_THROW_ON_ERROR)]);
            $complete=true;
            foreach ($expected as $product=>$qty) if (($totals[$product]??0)!==$qty) $complete=false;
            if ($complete) $this->records->change(new ChangeRecord($orderId,$actor,[],(int)$order['version'],'received'));
            return ['receipt_id'=>$receiptId,'order_id'=>$orderId,'status'=>$complete?'received':'ordered'];
        });
    }
}
