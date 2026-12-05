<?php
declare(strict_types=1);
namespace App\Commerce;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class GiftCardPurchase
{
    public function __construct(private Connection $db) {}

    public function create(string $id, string $owner, array $input): array
    {
        if (!Uuid::isValid($id) || !preg_match('/^[a-f0-9]{64}$/D',$owner)) {
            throw new \InvalidArgumentException('Invalid purchase identity');
        }
        $id = strtolower($id);
        $config = GiftCardLedger::configuration($input);
        $json = json_encode($config,JSON_THROW_ON_ERROR);
        $hash = hash('sha256',$json);
        return $this->db->transactional(function () use ($id,$owner,$config,$json,$hash): array {
            $this->db->executeStatement(
                "INSERT INTO gift_card_purchases (id,owner_hash,request_hash,amount_cents,currency,configuration,status,created_at) VALUES (?,?,?,?,?,?,'pending_payment',UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id=id",
                [$id,$owner,$hash,$config['amount_cents'],$config['currency'],$json]
            );
            $row = $this->db->fetchAssociative('SELECT owner_hash,request_hash FROM gift_card_purchases WHERE id=? FOR UPDATE',[$id]);
            if (!$row || !hash_equals($row['owner_hash'],$owner) || !hash_equals($row['request_hash'],$hash)) {
                throw new \DomainException('Purchase ID conflict');
            }
            return $this->read($id,$owner);
        });
    }

    public function read(string $id,string $owner): array
    {
        if (!Uuid::isValid($id)) throw new \InvalidArgumentException('Invalid purchase ID');
        $row = $this->db->fetchAssociative('SELECT id,amount_cents,currency,status,created_at FROM gift_card_purchases WHERE id=? AND owner_hash=?',[strtolower($id),$owner]);
        if (!$row) return [];
        $row['amount_cents'] = (int)$row['amount_cents'];
        return $row;
    }
}
