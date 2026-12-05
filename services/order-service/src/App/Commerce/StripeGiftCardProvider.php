<?php
declare(strict_types=1);
namespace App\Commerce;

/** Live checkout only. Test credentials cannot authorize stored monetary value. */
final class StripeGiftCardProvider
{
    public function enabled(): bool
    {
        return getenv('GIFT_CARD_STRIPE_ENABLED') === '1'
            && str_starts_with(getenv('GIFT_CARD_STRIPE_SECRET') ?: '', 'sk_live_')
            && $this->origin() !== null;
    }

    private function origin(): ?string
    {
        $value = rtrim(getenv('GIFT_CARD_SHOP_ORIGIN') ?: '', '/');
        return preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?$~D', $value) ? $value : null;
    }

    public function start(string $purchaseId, int $cents): array
    {
        if (!$this->enabled() || !in_array($cents, GiftCardLedger::AMOUNTS,true)) throw new \DomainException('Gift card payment unavailable');
        return $this->createSession($purchaseId,$cents,false);
    }

    /** Internal order-side entry point; amount must come from persisted tender allocation. */
    public function startOrder(string $orderId,int $cents):array
    {
        if (!$this->enabled() || getenv('ORDER_REAL_STRIPE_ENABLED')!=='1' || !\Ramsey\Uuid\Uuid::isValid($orderId) || $cents<50 || $cents>99999999) {
            throw new \DomainException('Real order payment unavailable');
        }
        return $this->createSession($orderId,$cents,true);
    }

    private function createSession(string $purchaseId,int $cents,bool $order):array
    {
        $origin = $this->origin();
        $return=$order?'/orders/'.$purchaseId:'/gift-cards?purchase='.$purchaseId;
        $session = $this->request('/checkout/sessions', [
            'mode'=>'payment',
            'client_reference_id'=>$purchaseId,
            'success_url'=>$origin.$return,
            'cancel_url'=>$origin.$return.($order?'?':'&').'cancelled=1',
            'payment_method_types'=>['card'],
            'line_items'=>[['quantity'=>1,'price_data'=>['currency'=>'eur','unit_amount'=>$cents,'product_data'=>['name'=>$order?'BroWorld Order — remaining payment':'BroWorld Gift Card']]]],
        ], ($order?'shop-order-':'gift-card-').$purchaseId);
        $this->assertBinding($session,$purchaseId,$cents);
        if (!is_string($session['url']??null) || !str_starts_with($session['url'],'https://checkout.stripe.com/')) throw new \RuntimeException('Invalid checkout URL');
        return ['reference'=>$session['id'],'url'=>$session['url']];
    }

    public function resume(string $reference,string $purchaseId,int $cents): array
    {
        if (!$this->enabled() || !preg_match('/^cs_live_[a-zA-Z0-9_]+$/D',$reference)) throw new \DomainException('Gift card payment unavailable');
        $session=$this->request('/checkout/sessions/'.rawurlencode($reference));
        $this->assertBinding($session,$purchaseId,$cents);
        if ($session['id']!==$reference) throw new \DomainException('Payment reference mismatch');
        if (($session['status']??null)==='complete') return ['status'=>'payment_completed'];
        if (($session['status']??null)!=='open') return ['status'=>'payment_expired'];
        if (!is_string($session['url']??null)||!str_starts_with($session['url'],'https://checkout.stripe.com/')) throw new \RuntimeException('Invalid checkout URL');
        return ['url'=>$session['url'],'status'=>'pending_payment'];
    }

    public function status(string $reference,string $purchaseId,int $cents): array
    {
        if (!$this->enabled() || !preg_match('/^cs_live_[a-zA-Z0-9_]+$/D',$reference)) throw new \DomainException('Gift card payment unavailable');
        $session = $this->request('/checkout/sessions/'.rawurlencode($reference));
        $this->assertBinding($session,$purchaseId,$cents);
        if ($session['id'] !== $reference) throw new \DomainException('Payment reference mismatch');
        $paid=($session['payment_status']??null)==='paid' && ($session['status']??null)==='complete';
        $reversed=false;
        if ($paid) {
            $intent=$session['payment_intent']??null;
            if (!is_string($intent)||!preg_match('/^pi_[a-zA-Z0-9]+$/D',$intent)) throw new \RuntimeException('Payment intent unavailable');
            $payment=$this->request('/payment_intents/'.rawurlencode($intent).'?expand%5B%5D=latest_charge');
            $charge=$payment['latest_charge']??null;
            if (($payment['id']??null)!==$intent || ($payment['livemode']??null)!==true || ($payment['currency']??null)!=='eur'
                || ($payment['amount_received']??null)!==$cents || !is_array($charge)
                || ($charge['payment_intent']??null)!==$intent || ($charge['livemode']??null)!==true
                || ($charge['amount_captured']??null)!==$cents || ($charge['currency']??null)!=='eur') {
                throw new \DomainException('Payment capture mismatch');
            }
            $reversed=($charge['refunded']??null)!==false || ($charge['amount_refunded']??null)!==0 || ($charge['disputed']??null)!==false;
            $paid=!$reversed && ($payment['status']??null)==='succeeded' && ($charge['paid']??null)===true && ($charge['captured']??null)===true;
        }
        return ['paid'=>$paid,'expired'=>($session['status']??null)==='expired','reversed'=>$reversed];
    }

    /** Internal primitive: caller must persist the operation and retry deadline before calling. */
    public function refundOrder(string $reference,string $orderId,int $captured,int $refund,string $operationId,?string $refundReference=null):array
    {
        if(!$this->enabled()||getenv('ORDER_EXTERNAL_REFUND_ENABLED')!=='1'||!preg_match('/^cs_live_[a-zA-Z0-9_]+$/D',$reference)||!\Ramsey\Uuid\Uuid::isValid($orderId)||!\Ramsey\Uuid\Uuid::isValid($operationId)||$refund<1||$refund>$captured)throw new \DomainException('External refund unavailable');
        $session=$this->request('/checkout/sessions/'.rawurlencode($reference));
        $this->assertBinding($session,$orderId,$captured);
        if($session['id']!==$reference||($session['status']??null)!=='complete'||($session['payment_status']??null)!=='paid')throw new \DomainException('Refund payment mismatch');
        $intent=$session['payment_intent']??null;
        if(!is_string($intent)||!preg_match('/^pi_[a-zA-Z0-9]+$/D',$intent))throw new \DomainException('Payment intent unavailable');
        $payment=$this->request('/payment_intents/'.rawurlencode($intent).'?expand%5B%5D=latest_charge');
        $charge=$payment['latest_charge']??null;
        if(($payment['id']??null)!==$intent||($payment['livemode']??null)!==true||($payment['status']??null)!=='succeeded'||($payment['amount_received']??null)!==$captured||($payment['currency']??null)!=='eur'||!is_array($charge)||($charge['payment_intent']??null)!==$intent||($charge['amount_captured']??null)!==$captured||($charge['currency']??null)!=='eur'||($charge['livemode']??null)!==true||($charge['disputed']??null)!==false||($charge['captured']??null)!==true)throw new \DomainException('Refund capture mismatch');
        $id=$charge['id']??null;
        if(!is_string($id)||!preg_match('/^ch_[a-zA-Z0-9]+$/D',$id))throw new \DomainException('Invalid charge');
        if($refundReference!==null){
            if(!preg_match('/^re_[a-zA-Z0-9]+$/D',$refundReference))throw new \DomainException('Invalid refund reference');
            $result=$this->request('/refunds/'.rawurlencode($refundReference));
            if(($result['id']??null)!==$refundReference)throw new \DomainException('Refund reference mismatch');
            return $this->assertRefund($result,$id,$refund,$operationId,$orderId);
        }
        $result=$this->request('/refunds',['charge'=>$id,'amount'=>$refund,'metadata'=>['order_id'=>$orderId,'operation_id'=>$operationId]],'shop-refund-'.$operationId);
        return $this->assertRefund($result,$id,$refund,$operationId,$orderId);
    }

    private function assertRefund(array $result,string $charge,int $refund,string $operationId,string $orderId):array
    {
        $id=$result['id']??null;
        if(!is_string($id)||!preg_match('/^re_[a-zA-Z0-9]+$/D',$id)||($result['charge']??null)!==$charge||($result['amount']??null)!==$refund||($result['currency']??null)!=='eur'||($result['metadata']['operation_id']??null)!==$operationId||($result['metadata']['order_id']??null)!==$orderId)throw new \DomainException('Refund binding mismatch');
        $status=$result['status']??null;
        if(!in_array($status,['succeeded','pending','requires_action','failed','canceled'],true))throw new \RuntimeException('Unknown refund status');
        return ['reference'=>$id,'status'=>$status,'refunded_cents'=>$status==='succeeded'?$refund:0];
    }

    public function assertBinding(array $session,string $purchaseId,int $cents): void
    {
        if (($session['livemode']??null)!==true || ($session['mode']??null)!=='payment'
            || ($session['client_reference_id']??null)!==$purchaseId
            || ($session['amount_total']??null)!==$cents || ($session['currency']??null)!=='eur'
            || !is_string($session['id']??null) || !preg_match('/^cs_live_[a-zA-Z0-9_]+$/D',$session['id'])) {
            throw new \DomainException('Gift card payment binding mismatch');
        }
    }

    private function request(string $path,?array $payload=null,?string $key=null): array
    {
        $curl = curl_init('https://api.stripe.com/v1'.$path);
        $headers = ['Authorization: Bearer '.getenv('GIFT_CARD_STRIPE_SECRET'),'Accept: application/json'];
        if ($payload!==null) {
            $headers[]='Content-Type: application/x-www-form-urlencoded';
            $headers[]='Idempotency-Key: '.$key;
            curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($payload));
        }
        curl_setopt_array($curl,[CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
        $raw=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
        if (!is_string($raw)||$status<200||$status>=300) throw new \RuntimeException('Gift card provider unavailable');
        return json_decode($raw,true,512,JSON_THROW_ON_ERROR);
    }
}
