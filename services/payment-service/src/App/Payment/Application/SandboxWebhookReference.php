<?php
declare(strict_types=1);
namespace App\Payment\Application;

/** Whitelist only order/session identifiers; never store the raw webhook or trust its status. */
final class SandboxWebhookReference
{
    public static function extract(string $provider,string $type,array $event): ?string
    {
        if ($provider==='stripe' && in_array($type,['checkout.session.completed','checkout.session.expired','checkout.session.async_payment_succeeded','checkout.session.async_payment_failed'],true)) {
            $id=$event['data']['object']['id']??null;
            return is_string($id)&&preg_match('/^cs_test_[a-zA-Z0-9_]{1,240}$/D',$id)?$id:null;
        }
        if ($provider==='paypal') {
            $id=match($type) {
                'CHECKOUT.ORDER.APPROVED','CHECKOUT.ORDER.COMPLETED'=>$event['resource']['id']??null,
                'PAYMENT.AUTHORIZATION.CREATED','PAYMENT.AUTHORIZATION.VOIDED','PAYMENT.CAPTURE.COMPLETED','PAYMENT.CAPTURE.DENIED','PAYMENT.CAPTURE.REFUNDED'=>$event['resource']['supplementary_data']['related_ids']['order_id']??null,
                default=>null,
            };
            return is_string($id)&&preg_match('/^[A-Za-z0-9]{8,64}$/D',$id)?$id:null;
        }
        return null;
    }
}
