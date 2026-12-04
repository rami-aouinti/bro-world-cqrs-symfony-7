<?php
declare(strict_types=1);
namespace App\Fraud\Application;

use App\Fraud\Domain\CheckoutRiskPolicy;
use App\Fraud\Infrastructure\RecordRepository;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class CheckoutAssessment
{
    public function __construct(private Connection $db,private RecordRepository $records) {}

    public function assess(string $orderId,int $cents,string $currency): array
    {
        if (!Uuid::isValid($orderId)) throw new \InvalidArgumentException('Invalid order');
        $orderId=strtolower($orderId);
        $risk=CheckoutRiskPolicy::assess($cents,$currency);
        $id=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:fraud:checkout:'.$orderId)->toString();
        return $this->db->transactional(function () use ($id,$orderId,$cents,$currency,$risk): array {
            $fingerprint=hash('sha256',json_encode([$orderId,$cents,$currency],JSON_THROW_ON_ERROR));
            $this->db->executeStatement('INSERT INTO fraud_checkout_requests (order_id,request_hash) VALUES (?,?) ON DUPLICATE KEY UPDATE order_id=order_id',[$orderId,$fingerprint]);
            if ($this->db->fetchOne('SELECT request_hash FROM fraud_checkout_requests WHERE order_id=? FOR UPDATE',[$orderId])!==$fingerprint) {
                throw new \DomainException('Conflicting checkout assessment');
            }
            $row=$this->records->find($id);
            if ($row===null) {
                $this->records->change(new ChangeRecord($id,'checkout-policy-v1',['order_id'=>$orderId]+$risk));
                $this->records->change(new ChangeRecord($id,'checkout-policy-v1',[],1,'reviewed'));
                if ($risk['score']<70) $this->records->change(new ChangeRecord($id,'checkout-policy-v1',[],2,'approved'));
                $row=$this->records->find($id);
            }
            if ($row===null || $row['data']['order_id']!==$orderId) throw new \DomainException('Assessment mismatch');
            return ['order_id'=>$orderId,'assessment_id'=>$id,'decision'=>match($row['status']){'approved'=>'approved','rejected'=>'rejected',default=>'manual_review'}];
        });
    }
}
