<?php
declare(strict_types=1);

namespace App\Payment\Application;

use App\Payment\Provider\SandboxRefundProvider;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

/** Reserve refundable balance before remote I/O; unknown outcomes remain reserved. */
final readonly class SandboxRefunds
{
    public function __construct(private Connection $db,private SandboxAttemptStore $attempts,private SandboxCheckoutLab $lab,private SandboxRefundProvider $provider) {}

    public static function assertBalance(int $amount,int $captured,int $reserved): void
    {
        if ($amount<1||$reserved<0||$amount>$captured-$reserved) throw new \DomainException('Refund exceeds available balance');
    }

    public function refund(string $owner,string $attempt,string $operation,int $cents): array
    {
        if (!Uuid::isValid($attempt)||!Uuid::isValid($operation)||$cents<1) throw new \InvalidArgumentException('Invalid refund request');
        if (!$this->lab->config()['enabled']) throw new \DomainException('Sandbox disabled');
        return $this->attempts->locked($attempt,function()use($owner,$attempt,$operation,$cents){
            $a=$this->attempts->owned($owner,$attempt);
            if ($a['status']!=='succeeded'||!in_array($a['provider'],['stripe','paypal','fake'],true)||!$this->lab->config()[$a['provider']]) throw new \DomainException('Captured sandbox payment required');
            $old=$this->db->fetchAssociative('SELECT * FROM payment_sandbox_refunds WHERE attempt_id=? AND operation_id=?',[$attempt,$operation]);
            if ($old && (int)$old['cents']!==$cents) throw new \DomainException('Refund idempotency conflict');
            if (!$old) {
                $reserved=(int)$this->db->fetchOne("SELECT COALESCE(SUM(cents),0) FROM payment_sandbox_refunds WHERE attempt_id=? AND status IN ('created','pending','succeeded')",[$attempt]);
                self::assertBalance($cents,(int)$a['cents'],$reserved);
                $this->db->insert('payment_sandbox_refunds',['attempt_id'=>$attempt,'operation_id'=>$operation,'cents'=>$cents,'status'=>'created','created_at'=>gmdate('Y-m-d H:i:s'),'updated_at'=>gmdate('Y-m-d H:i:s')]);
                $old=$this->db->fetchAssociative('SELECT * FROM payment_sandbox_refunds WHERE attempt_id=? AND operation_id=?',[$attempt,$operation]);
            }
            if (in_array($old['status'],['succeeded','failed'],true)) return $this->result($old,$a);
            // Do not resend an unknown remote operation beyond a conservative idempotency window.
            if ($a['provider']!=='fake'&&!$old['provider_reference']&&strtotime($old['created_at'].' UTC')<time()-3600) throw new \DomainException('Unknown provider outcome; manual reconciliation required');
            $result=$a['provider']==='fake'?['reference'=>null,'status'=>'succeeded']:$this->provider->execute($a,$this->lab->binding($owner,$attempt),$operation,$cents,$old['provider_reference']);
            $this->db->update('payment_sandbox_refunds',['status'=>$result['status'],'provider_reference'=>$result['reference'],'updated_at'=>gmdate('Y-m-d H:i:s')],['attempt_id'=>$attempt,'operation_id'=>$operation]);
            return $this->result(array_replace($old,['status'=>$result['status']]),$a);
        });
    }

    public function history(string $owner): array
    {
        if (!$this->lab->config()['enabled']) throw new \DomainException('Sandbox disabled');
        $rows=$this->db->fetchAllAssociative('SELECT r.attempt_id,r.operation_id,r.cents,r.status,r.created_at,a.provider,a.currency FROM payment_sandbox_refunds r JOIN payment_sandbox_attempts a ON a.id=r.attempt_id WHERE a.owner_hash=? ORDER BY r.created_at DESC LIMIT 100',[$owner]);
        return ['items'=>array_map(static fn(array $r)=>array_replace($r,['cents'=>(int)$r['cents']]),$rows)];
    }

    private function result(array $row,array $attempt): array
    {
        return ['attempt'=>$row['attempt_id'],'operation'=>$row['operation_id'],'status'=>$row['status'],'cents'=>(int)$row['cents'],'currency'=>$attempt['currency'],'provider'=>$attempt['provider']];
    }
}
