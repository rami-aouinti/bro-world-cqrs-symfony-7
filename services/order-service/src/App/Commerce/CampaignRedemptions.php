<?php
declare(strict_types=1);
namespace App\Commerce;
use Doctrine\DBAL\Connection;

final readonly class CampaignRedemptions
{
    public function __construct(private Connection $db) {}

    /** Caller owns the order transaction. Serialize competing claims in stable UUID order. */
    public function choose(array $candidates,string $owner,bool $lock=true): ?array
    {
        $ids=array_values(array_unique(array_column($candidates,'campaign_id')));
        sort($ids,SORT_STRING);
        if ($lock) foreach ($ids as $id) {
            $this->db->executeStatement('INSERT INTO order_campaign_locks(campaign_id) VALUES(?) ON DUPLICATE KEY UPDATE campaign_id=VALUES(campaign_id)',[$id]);
            $this->db->fetchOne('SELECT campaign_id FROM order_campaign_locks WHERE campaign_id=? FOR UPDATE',[$id]);
        }
        foreach ($candidates as $rule) {
            $id=$rule['campaign_id'];
            // Unlimited campaigns need no claim scan; preserve the lock acquisition above.
            if ($rule['max_uses']<=0 && $rule['per_customer']<=0 && $rule['budget_minor']<=0) return $rule;
            // Locking reads see committed changes even under MySQL REPEATABLE READ.
            $claims=$this->db->fetchAllAssociative('SELECT owner_hash,discount_cents FROM order_campaign_claims WHERE campaign_id=? AND released_at IS NULL'.($lock?' FOR UPDATE':''),[$id]);
            $uses=count($claims);$customer=0;$spent=0;
            foreach ($claims as $claim) {$spent+=(int)$claim['discount_cents'];if($claim['owner_hash']===$owner)$customer++;}
            if (($rule['max_uses']>0&&$uses>=$rule['max_uses'])||($rule['per_customer']>0&&$customer>=$rule['per_customer'])||($rule['budget_minor']>0&&$spent+$rule['discount_cents']>$rule['budget_minor'])) continue;
            return $rule;
        }
        return null;
    }
    public function release(string $orderId): void
    {
        $id=$this->db->fetchOne('SELECT campaign_id FROM order_campaign_claims WHERE order_id=?',[$orderId]);
        if ($id===false) return;
        $this->db->executeStatement('INSERT INTO order_campaign_locks(campaign_id) VALUES(?) ON DUPLICATE KEY UPDATE campaign_id=VALUES(campaign_id)',[$id]);
        $this->db->fetchOne('SELECT campaign_id FROM order_campaign_locks WHERE campaign_id=? FOR UPDATE',[$id]);
        $this->db->executeStatement('UPDATE order_campaign_claims SET released_at=? WHERE order_id=? AND released_at IS NULL',[gmdate('Y-m-d H:i:s'),$orderId]);
    }
}
