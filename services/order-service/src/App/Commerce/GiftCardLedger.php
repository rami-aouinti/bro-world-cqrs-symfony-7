<?php
declare(strict_types=1);
namespace App\Commerce;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class GiftCardLedger
{
    public const AMOUNTS = [2500,5000,7500,10000,15000,20000,25000,30000];
    public const DESIGNS = ['Classic','Premium','Birthday','Christmas'];

    public function __construct(private Connection $db) {}

    /** Internal primitive only. Must not be exposed until order reservation and compensation are integrated. */
    public function debit(string $code, string $operationId, int $cents, string $currency): array
    {
        if (!Uuid::isValid($operationId) || $cents < 1 || $currency !== 'EUR' || !preg_match('/^[a-f0-9]{64}$/D', $code)) {
            throw new \InvalidArgumentException('Invalid gift card operation');
        }
        return $this->db->transactional(function () use ($code,$operationId,$cents,$currency): array {
            $card = $this->db->fetchAssociative('SELECT * FROM gift_cards WHERE code_hash=? FOR UPDATE', [hash('sha256',$code)]);
            if (!$card) throw new \DomainException('Gift card unavailable');
            $old = $this->db->fetchAssociative('SELECT * FROM gift_card_operations WHERE id=?', [$operationId]);
            if ($old) {
                if ($old['card_id'] !== $card['id'] || $old['kind'] !== 'debit' || (int)$old['cents'] !== $cents || $card['currency'] !== $currency) {
                    throw new \DomainException('Operation ID conflict');
                }
                return ['operation_id'=>$operationId,'balance_cents'=>(int)$old['balance_after'],'currency'=>$currency];
            }
            $now = gmdate('Y-m-d H:i:s');
            if ($card['status'] !== 'active' || $card['currency'] !== $currency || ($card['expires_at'] !== null && $card['expires_at'] <= $now)) {
                throw new \DomainException('Gift card unavailable');
            }
            $balance = (int)$card['balance_cents'];
            if ($cents > $balance) throw new \DomainException('Insufficient gift card balance');
            $after = $balance - $cents;
            $this->db->update('gift_cards',['balance_cents'=>$after,'status'=>$after===0?'depleted':'active'],['id'=>$card['id']]);
            $this->db->insert('gift_card_operations',['id'=>$operationId,'card_id'=>$card['id'],'kind'=>'debit','cents'=>$cents,'balance_after'=>$after,'created_at'=>$now]);
            return ['operation_id'=>$operationId,'balance_cents'=>$after,'currency'=>$currency];
        });
    }

    /** Validate configuration without accepting client-side prices or currency. */
    public static function configuration(array $input): array
    {
        $amount = $input['amount_cents'] ?? null;
        $design = $input['design'] ?? null;
        if (!in_array($amount,self::AMOUNTS,true) || !in_array($design,self::DESIGNS,true)) {
            throw new \InvalidArgumentException('Invalid gift card configuration');
        }
        $result = ['amount_cents'=>$amount,'currency'=>'EUR','design'=>$design];
        foreach (['sender'=>80,'recipient'=>80,'message'=>240] as $key=>$max) {
            $value = $input[$key] ?? '';
            if (!is_string($value) || !mb_check_encoding($value,'UTF-8') || mb_strlen($value,'UTF-8') > $max) {
                throw new \InvalidArgumentException('Invalid gift card personalization');
            }
            $result[$key] = trim($value);
        }
        return $result;
    }
}
