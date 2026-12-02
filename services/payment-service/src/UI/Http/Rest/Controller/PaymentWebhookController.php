<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Payment\Application\WebhookInbox;
use App\Payment\Application\SandboxWebhookReference;
use App\Payment\Provider\{StripeSignature,PayPalSandbox};
use Symfony\Component\HttpFoundation\{Request,JsonResponse};
use Symfony\Component\Routing\Attribute\Route;
final readonly class PaymentWebhookController
{
    public function __construct(private WebhookInbox $inbox,private PayPalSandbox $paypal) {}
    #[Route('/payments/webhooks/{provider}',methods:['POST'],requirements:['provider'=>'stripe|paypal'])]
    public function receive(string $provider,Request $request): JsonResponse
    {
        if (getenv('PAYMENT_SANDBOX_WEBHOOKS')!=='1') return new JsonResponse(['error'=>'Webhooks disabled'],404);
        $body=$request->getContent();
        if (strlen($body)>262144) return new JsonResponse(['error'=>'Payload too large'],413);
        try {
            $event=json_decode($body,true,512,JSON_THROW_ON_ERROR);
            if (!is_array($event)) throw new \InvalidArgumentException();
            if ($provider==='stripe') {
                $valid=StripeSignature::valid($body,$request->headers->get('Stripe-Signature',''),getenv('STRIPE_WEBHOOK_SECRET')?:'',time()) && ($event['livemode']??true)===false;
                $type=$event['type']??null;
            } else {
                $headers=[];foreach (['paypal-auth-algo','paypal-cert-url','paypal-transmission-id','paypal-transmission-sig','paypal-transmission-time'] as $h) $headers[$h]=$request->headers->get($h,'');
                $valid=$this->paypal->verify($headers,$event);$type=$event['event_type']??null;
            }
            if (!$valid) return new JsonResponse(['error'=>'Invalid signature'],400);
            if (!is_string($event['id']??null)||!is_string($type)) throw new \InvalidArgumentException();
            $this->inbox->record($provider,$event['id'],$type,$body,SandboxWebhookReference::extract($provider,$type,$event));
            return new JsonResponse(['received'=>true]);
        } catch (\JsonException|\InvalidArgumentException) { return new JsonResponse(['error'=>'Invalid event'],400); }
        catch (\DomainException) { return new JsonResponse(['error'=>'Conflicting event'],409); }
        catch (\Throwable) { return new JsonResponse(['error'=>'Webhook unavailable'],503); }
    }
}
