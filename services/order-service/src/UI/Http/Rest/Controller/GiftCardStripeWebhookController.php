<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;

use App\Commerce\StripeWebhookSignature;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;

final readonly class GiftCardStripeWebhookController
{
    public function __construct(private Connection $db) {}

    #[Route('/webhooks/gift-cards/stripe',methods:['POST'])]
    public function receive(Request $request):JsonResponse
    {
        $secret=getenv('GIFT_CARD_STRIPE_WEBHOOK_SECRET')?:'';
        if(getenv('GIFT_CARD_PURCHASE_ENABLED')!=='1'||!str_starts_with($secret,'whsec_'))return new JsonResponse(['error'=>'Webhook unavailable'],503);
        $raw=$request->getContent();
        if(strlen($raw)>262144)return new JsonResponse(['error'=>'Payload too large'],413);
        if(!StripeWebhookSignature::valid($raw,(string)$request->headers->get('Stripe-Signature',''),$secret,time()))return new JsonResponse(['error'=>'Invalid signature'],401);
        try{$event=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(\JsonException){return new JsonResponse(['error'=>'Invalid payload'],400);}
        if(!is_array($event)||($event['livemode']??null)!==true)return new JsonResponse(['received'=>true]);
        $type=$event['type']??null;
        if(!in_array($type,['checkout.session.completed','checkout.session.async_payment_succeeded','checkout.session.async_payment_failed','checkout.session.expired'],true))return new JsonResponse(['received'=>true]);
        $id=$event['id']??null;$reference=$event['data']['object']['id']??null;
        if(!is_string($id)||!preg_match('/^evt_[a-zA-Z0-9_]{1,120}$/D',$id)||!is_string($reference)||!preg_match('/^cs_live_[a-zA-Z0-9_]{1,240}$/D',$reference))return new JsonResponse(['error'=>'Invalid identifiers'],400);
        try{
            $this->db->transactional(function()use($id,$reference,$type):void{
                // Only known session bindings can schedule work; the event never authorizes credit.
                $session=$this->db->fetchAssociative("SELECT purchase_id FROM gift_card_payment_sessions WHERE provider='stripe' AND provider_reference=? FOR UPDATE",[$reference]);
                if(!$session)throw new \OutOfBoundsException('Session binding not available');
                $added=$this->db->executeStatement('INSERT IGNORE INTO gift_card_stripe_inbox(event_id,event_type,session_reference,received_at) VALUES(?,?,?,UTC_TIMESTAMP())',[$id,$type,$reference]);
                if($added===1)$this->db->executeStatement('UPDATE gift_card_payment_sessions SET next_check_at=UTC_TIMESTAMP() WHERE purchase_id=?',[$session['purchase_id']]);
                else{
                    $existing=$this->db->fetchAssociative('SELECT event_type,session_reference FROM gift_card_stripe_inbox WHERE event_id=?',[$id]);
                    if(!$existing||$existing['event_type']!==$type||$existing['session_reference']!==$reference)throw new \DomainException('Event conflict');
                }
            });
        }catch(\DomainException){return new JsonResponse(['error'=>'Event conflict'],409);}
        catch(\Throwable){return new JsonResponse(['error'=>'Retry webhook'],503);}
        return new JsonResponse(['received'=>true],202);
    }
}
