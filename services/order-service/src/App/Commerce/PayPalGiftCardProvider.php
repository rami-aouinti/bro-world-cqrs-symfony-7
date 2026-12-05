<?php
declare(strict_types=1);
namespace App\Commerce;

/** Live endpoint only. No sandbox credentials or simulated captures. */
final class PayPalGiftCardProvider
{
    private const BASE='https://api-m.paypal.com';
    public function enabled():bool
    {
        return getenv('GIFT_CARD_PAYPAL_ENABLED')==='1'
            && (getenv('GIFT_CARD_PAYPAL_CLIENT_ID')?:'')!==''
            && (getenv('GIFT_CARD_PAYPAL_SECRET')?:'')!==''
            && (getenv('GIFT_CARD_PAYPAL_MERCHANT_ID')?:'')!==''
            && preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?$~D',$this->origin())===1;
    }
    private function origin():string{return rtrim(getenv('GIFT_CARD_SHOP_ORIGIN')?:'','/');}
    private function amount(int $cents):string{return sprintf('%d.%02d',intdiv($cents,100),$cents%100);}
    private function assertEnabled():void{if(!$this->enabled())throw new \DomainException('PayPal unavailable');}

    public function start(string $purchaseId,int $cents):array
    {
        $this->assertEnabled();
        if(!\Ramsey\Uuid\Uuid::isValid($purchaseId)||!in_array($cents,GiftCardLedger::AMOUNTS,true))throw new \InvalidArgumentException('Invalid gift card purchase');
        return $this->create($purchaseId,$cents,false);
    }
    public function startOrder(string $orderId,int $cents):array
    {
        $this->assertEnabled();
        if(getenv('ORDER_REAL_PAYPAL_ENABLED')!=='1'||!\Ramsey\Uuid\Uuid::isValid($orderId)||$cents<1||$cents>99999999)throw new \DomainException('Real PayPal order unavailable');
        return $this->create($orderId,$cents,true);
    }
    private function create(string $purchaseId,int $cents,bool $physical):array
    {
        $return=$physical?'/orders/'.$purchaseId:'/gift-cards?purchase='.$purchaseId;
        $order=$this->request('/v2/checkout/orders','POST',[
            'intent'=>'CAPTURE',
            'purchase_units'=>[['reference_id'=>$purchaseId,'custom_id'=>$purchaseId,'amount'=>['currency_code'=>'EUR','value'=>$this->amount($cents)]]],
            'payment_source'=>['paypal'=>['experience_context'=>['shipping_preference'=>'NO_SHIPPING','user_action'=>'PAY_NOW','return_url'=>$this->origin().$return,'cancel_url'=>$this->origin().$return.($physical?'?':'&').'cancelled=1']]],
        ],$this->requestId($purchaseId,$physical?'order-create':'create'));
        if(!is_string($order['id']??null))throw new \RuntimeException('PayPal order missing');
        // Fetch the canonical representation, not the abbreviated create response.
        return $this->resume($order['id'],$purchaseId,$cents)+['reference'=>$order['id']];
    }
    public function resume(string $reference,string $purchaseId,int $cents):array
    {
        $order=$this->read($reference,$purchaseId,$cents);
        if(in_array($order['status']??null,['APPROVED','COMPLETED'],true))return ['status'=>'payment_completed'];
        if(($order['status']??null)==='VOIDED')return ['status'=>'payment_expired'];
        foreach($order['links']??[] as $link){
            $url=$link['href']??null;
            if(in_array($link['rel']??null,['approve','payer-action'],true)&&is_string($url)){
                $p=parse_url($url);
                if(($p['scheme']??null)==='https'&&($p['host']??null)==='www.paypal.com'&&!isset($p['user'])&&!isset($p['pass'])&&!isset($p['port']))return ['url'=>$url,'status'=>'pending_payment'];
            }
        }
        throw new \RuntimeException('PayPal approval URL unavailable');
    }
    /** Capture only an approved canonical order; retry with a stable request ID. */
    public function status(string $reference,string $purchaseId,int $cents):array
    {
        $order=$this->read($reference,$purchaseId,$cents);
        if(($order['status']??null)==='APPROVED'){
            $this->request('/v2/checkout/orders/'.$reference.'/capture','POST',new \stdClass(),$this->requestId($purchaseId,'capture'));
            $order=$this->read($reference,$purchaseId,$cents);
        }
        $captures=$order['purchase_units'][0]['payments']['captures']??[];
        if(($order['status']??null)!=='COMPLETED'||count($captures)!==1)return ['paid'=>false,'expired'=>($order['status']??null)==='VOIDED','reversed'=>false];
        $id=$captures[0]['id']??null;
        if(!is_string($id)||!preg_match('/^[A-Z0-9]{10,40}$/D',$id))throw new \DomainException('Invalid PayPal capture reference');
        $capture=$this->request('/v2/payments/captures/'.$id);
        if(($capture['id']??null)!==$id||($capture['amount']['currency_code']??null)!=='EUR'||($capture['amount']['value']??null)!==$this->amount($cents)
            ||($capture['supplementary_data']['related_ids']['order_id']??null)!==$reference)throw new \DomainException('PayPal capture binding mismatch');
        $reversed=in_array($capture['status']??null,['REFUNDED','PARTIALLY_REFUNDED','DECLINED','FAILED'],true);
        return ['paid'=>!$reversed&&($capture['status']??null)==='COMPLETED'&&($capture['final_capture']??null)===true,'expired'=>false,'reversed'=>$reversed];
    }
    /** Caller persists immutable allocation and bounds the unbound retry window. */
    public function refundOrder(string $reference,string $orderId,int $captured,int $refund,string $operationId,?string $refundReference=null):array
    {
        if(getenv('ORDER_EXTERNAL_REFUND_ENABLED')!=='1'||!\Ramsey\Uuid\Uuid::isValid($operationId)||$refund<1||$refund>$captured)throw new \DomainException('External refund unavailable');
        $order=$this->read($reference,$orderId,$captured);
        $captures=$order['purchase_units'][0]['payments']['captures']??[];
        if(($order['status']??null)!=='COMPLETED'||count($captures)!==1)throw new \DomainException('Capture unavailable');
        $id=$captures[0]['id']??null;
        if(!is_string($id)||!preg_match('/^[A-Z0-9]{10,40}$/D',$id))throw new \DomainException('Invalid capture reference');
        $capture=$this->request('/v2/payments/captures/'.$id);
        if(($capture['id']??null)!==$id||($capture['amount']['currency_code']??null)!=='EUR'||($capture['amount']['value']??null)!==$this->amount($captured)||($capture['supplementary_data']['related_ids']['order_id']??null)!==$reference||!in_array($capture['status']??null,['COMPLETED','PARTIALLY_REFUNDED','REFUNDED'],true))throw new \DomainException('Capture binding mismatch');
        if($refundReference===null){
            $result=$this->request('/v2/payments/captures/'.$id.'/refund','POST',['amount'=>['currency_code'=>'EUR','value'=>$this->amount($refund)],'invoice_id'=>$operationId],$this->requestId($operationId,'order-refund'));
            $refundReference=$result['id']??null;
        }
        if(!is_string($refundReference)||!preg_match('/^[A-Z0-9]{10,40}$/D',$refundReference))throw new \DomainException('Refund reference unavailable');
        $result=$this->request('/v2/payments/refunds/'.$refundReference);
        $bound=false;
        foreach($result['links']??[] as $link){
            if(($link['rel']??null)==='up'&&($link['href']??null)===self::BASE.'/v2/payments/captures/'.$id)$bound=true;
        }
        if(!$bound||($result['id']??null)!==$refundReference||($result['invoice_id']??null)!==$operationId||($result['amount']['currency_code']??null)!=='EUR'||($result['amount']['value']??null)!==$this->amount($refund))throw new \DomainException('Refund binding mismatch');
        $status=match($result['status']??null){'COMPLETED'=>'succeeded','PENDING'=>'pending','CANCELLED'=>'canceled','FAILED'=>'failed',default=>throw new \DomainException('Unknown refund status')};
        return ['reference'=>$refundReference,'status'=>$status,'refunded_cents'=>$status==='succeeded'?$refund:0];
    }
    private function read(string $reference,string $purchaseId,int $cents):array
    {
        $this->assertEnabled();
        if(!preg_match('/^[A-Z0-9]{10,40}$/D',$reference))throw new \InvalidArgumentException('Invalid PayPal reference');
        $order=$this->request('/v2/checkout/orders/'.$reference);
        $this->assertBinding($order,$reference,$purchaseId,$cents);
        return $order;
    }
    public function assertBinding(array $order,string $reference,string $purchaseId,int $cents):void
    {
        $units=$order['purchase_units']??[];
        $unit=$units[0]??[];
        if(($order['id']??null)!==$reference||($order['intent']??null)!=='CAPTURE'||count($units)!==1
            ||($unit['reference_id']??null)!==$purchaseId||($unit['custom_id']??null)!==$purchaseId
            ||($unit['amount']['currency_code']??null)!=='EUR'||($unit['amount']['value']??null)!==$this->amount($cents)
            ||($unit['payee']['merchant_id']??null)!==getenv('GIFT_CARD_PAYPAL_MERCHANT_ID'))throw new \DomainException('PayPal order binding mismatch');
    }
    private function requestId(string $id,string $operation):string
    {
        return \Ramsey\Uuid\Uuid::uuid5(\Ramsey\Uuid\Uuid::NAMESPACE_URL,'gift-card:paypal:'.$id.':'.$operation)->toString();
    }
    private function request(string $path,string $method='GET',array|\stdClass|null $body=null,?string $key=null):array
    {
        $token=$this->http('/v1/oauth2/token','POST',['Content-Type: application/x-www-form-urlencoded'],'grant_type=client_credentials',true);
        if(!is_string($token['access_token']??null)||$token['access_token']==='')throw new \RuntimeException('PayPal authentication failed');
        $headers=['Authorization: Bearer '.$token['access_token'],'Content-Type: application/json','Accept: application/json','Prefer: return=representation'];
        if($key!==null)$headers[]='PayPal-Request-Id: '.$key;
        return $this->http($path,$method,$headers,$body===null?null:json_encode($body,JSON_THROW_ON_ERROR));
    }
    private function http(string $path,string $method,array $headers,?string $body,bool $basic=false):array
    {
        $curl=curl_init(self::BASE.$path);
        curl_setopt_array($curl,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
        if($basic)curl_setopt($curl,CURLOPT_USERPWD,getenv('GIFT_CARD_PAYPAL_CLIENT_ID').':'.getenv('GIFT_CARD_PAYPAL_SECRET'));
        if($body!==null)curl_setopt($curl,CURLOPT_POSTFIELDS,$body);
        $raw=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
        if(!is_string($raw)||$status<200||$status>=300)throw new \RuntimeException('PayPal provider unavailable');
        $data=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($data))throw new \RuntimeException('Invalid PayPal response');
        return $data;
    }
}
