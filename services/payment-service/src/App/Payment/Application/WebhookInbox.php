<?php
declare(strict_types=1);
namespace App\Payment\Application;
use Doctrine\DBAL\Connection;
final readonly class WebhookInbox
{
    public function __construct(private Connection $db) {}
    public function record(string $provider,string $id,string $type,string $body, ?string $reference=null): void
    {
        if (!preg_match('/^[A-Za-z0-9_.-]{1,128}$/D',$id)||!preg_match('/^[A-Za-z0-9_.-]{1,128}$/D',$type)) throw new \InvalidArgumentException('Invalid event');
        $hash=hash('sha256',$body);
        $this->db->transactional(function () use ($provider,$id,$type,$hash,$reference): void {
            $this->db->executeStatement('INSERT INTO payment_webhook_inbox(provider,event_id,event_type,body_hash,received_at) VALUES(?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE event_id=event_id',[$provider,$id,$type,$hash]);
            $old=$this->db->fetchOne('SELECT body_hash FROM payment_webhook_inbox WHERE provider=? AND event_id=?',[$provider,$id]);
            if (!hash_equals((string)$old,$hash)) throw new \DomainException('Conflicting webhook event');
            if ($reference!==null) $this->db->executeStatement('INSERT INTO payment_sandbox_webhook_jobs(provider,event_id,provider_reference,created_at) VALUES(?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE event_id=event_id',[$provider,$id,$reference]);
        });
    }
}
