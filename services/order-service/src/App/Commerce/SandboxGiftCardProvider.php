<?php
declare(strict_types=1);
namespace App\Commerce;

/** Demo only. Activation must create a non-redeemable demo card. */
final class SandboxGiftCardProvider
{
    public function enabled():bool{return getenv('GIFT_CARD_SANDBOX_ENABLED')==='1';}
    private function reference(string $id,int $cents):string
    {
        if(!$this->enabled()||!\Ramsey\Uuid\Uuid::isValid($id)||!in_array($cents,GiftCardLedger::AMOUNTS,true))throw new \DomainException('Sandbox unavailable');
        return 'sandbox-'.strtolower($id);
    }
    public function start(string $id,int $cents):array{return ['reference'=>$this->reference($id,$cents),'status'=>'payment_completed'];}
    public function resume(string $reference,string $id,int $cents):array
    {
        if(!hash_equals($this->reference($id,$cents),$reference))throw new \DomainException('Sandbox reference mismatch');
        return ['status'=>'payment_completed'];
    }
    public function status(string $reference,string $id,int $cents):array
    {
        $this->resume($reference,$id,$cents);
        return ['paid'=>true,'expired'=>false,'reversed'=>false];
    }
}
