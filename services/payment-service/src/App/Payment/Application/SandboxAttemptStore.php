<?php
declare(strict_types=1);

namespace App\Payment\Application;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

/** Separate sandbox journal. No writes to the commercial payment aggregate. */
final readonly class SandboxAttemptStore
{
    public function __construct(private Connection $db) {}

    public function locked(string $id, callable $work): array
    {
        if (!Uuid::isValid($id)) throw new \InvalidArgumentException('Invalid attempt ID');
        $lock='sandbox:'.strtolower($id);
        if (!(int)$this->db->fetchOne('SELECT GET_LOCK(?, 3)',[$lock])) throw new \RuntimeException('Attempt busy');
        try { return $work(); }
        finally { $this->db->fetchOne('SELECT RELEASE_LOCK(?)',[$lock]); }
    }

    public function begin(string $owner,string $provider,string $id,string $scenario): array
    {
        return $this->db->transactional(function()use($owner,$provider,$id,$scenario){
            $inserted=$this->db->executeStatement(
                'INSERT IGNORE INTO payment_sandbox_attempts(id,owner_hash,provider,scenario,status,cents,currency,created_at,updated_at) VALUES(?,?,?,?,\'created\',1000,\'EUR\',UTC_TIMESTAMP(),UTC_TIMESTAMP())',
                [$id,$owner,$provider,$scenario]);
            $row=$this->owned($owner,$id);
            if ($row['provider']!==$provider||$row['scenario']!==$scenario) throw new \DomainException('Attempt conflict');
            if ($inserted===1) $this->event($id,'created');
            return $row;
        });
    }

    public function owned(string $owner,string $id): array
    {
        $row=$this->db->fetchAssociative('SELECT * FROM payment_sandbox_attempts WHERE id=? AND owner_hash=?',[$id,$owner]);
        if (!$row) throw new \DomainException('Attempt unavailable');
        return $row;
    }

    public function recordStart(string $id,array $result): array
    {
        $status=$result['status']??'pending';
        if (!in_array($status,['pending','succeeded','declined'],true)) throw new \UnexpectedValueException('Invalid sandbox result');
        if ($status==='pending' && (!is_string($result['reference']??null)||strlen($result['reference'])>255||!is_string($result['url']??null)||strlen($result['url'])>4096)) throw new \UnexpectedValueException('Missing provider reference');
        return $this->db->transactional(function()use($id,$result,$status){
            $this->db->update('payment_sandbox_attempts',['status'=>$status,'provider_reference'=>$result['reference']??null,'checkout_url'=>$result['url']??null,'updated_at'=>gmdate('Y-m-d H:i:s')],['id'=>$id]);
            $this->event($id,$status);
            return $this->response($this->row($id));
        });
    }

    public function recordStatus(string $id,string $status): array
    {
        if (!in_array($status,['pending','authorized','succeeded','declined','expired','cancelled'],true)) throw new \UnexpectedValueException('Invalid status');
        return $this->db->transactional(function()use($id,$status){
            $old=$this->row($id);
            if (!self::allows($old['status'],$status)) throw new \DomainException('Invalid sandbox transition');
            if ($old['status']!==$status) {
                $this->db->update('payment_sandbox_attempts',['status'=>$status,'checkout_url'=>null,'updated_at'=>gmdate('Y-m-d H:i:s')],['id'=>$id]);
                $this->event($id,$status);
            }
            return $this->response($this->row($id),false);
        });
    }

    public static function allows(string $from,string $to): bool
    {
        return $from===$to||($from==='pending'&&in_array($to,['authorized','succeeded','declined','expired','cancelled'],true))||($from==='authorized'&&in_array($to,['succeeded','cancelled','expired','declined'],true));
    }

    public function response(array $row,bool $includeUrl=true): array
    {
        $result=['attempt'=>$row['id'],'provider'=>$row['provider'],'status'=>$row['status'],'cents'=>(int)$row['cents'],'currency'=>$row['currency']];
        if ($includeUrl&&$row['status']==='pending'&&$row['checkout_url']) $result['url']=$row['checkout_url'];
        return $result;
    }

    public function history(string $owner): array
    {
        $rows=$this->db->fetchAllAssociative("SELECT a.id,a.provider,a.scenario,a.status,a.cents,a.currency,a.created_at,a.updated_at,(SELECT COALESCE(SUM(r.cents),0) FROM payment_sandbox_refunds r WHERE r.attempt_id=a.id AND r.status IN ('created','pending','succeeded')) AS reserved_refund_cents,(SELECT COALESCE(SUM(r.cents),0) FROM payment_sandbox_refunds r WHERE r.attempt_id=a.id AND r.status='succeeded') AS refunded_cents FROM payment_sandbox_attempts a WHERE a.owner_hash=? ORDER BY a.created_at DESC,a.id DESC LIMIT 50",[$owner]);
        return array_map(static fn(array $r)=>array_replace($r,['cents'=>(int)$r['cents'],'reserved_refund_cents'=>(int)$r['reserved_refund_cents'],'refunded_cents'=>(int)$r['refunded_cents']]),$rows);
    }

    private function row(string $id): array
    {
        return $this->db->fetchAssociative('SELECT * FROM payment_sandbox_attempts WHERE id=? FOR UPDATE',[$id])?:throw new \OutOfBoundsException('Attempt missing');
    }
    private function event(string $id,string $status): void
    {
        $this->db->insert('payment_sandbox_events',['attempt_id'=>$id,'status'=>$status,'occurred_at'=>gmdate('Y-m-d H:i:s')]);
    }
}
