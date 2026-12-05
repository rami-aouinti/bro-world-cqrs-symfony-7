<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;

use App\Commerce\GiftCardOrderRefund;
use App\Commerce\MixedRefundOrchestrator;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
#[Route('/orders/admin/{id}/tender',requirements:['id'=>'[0-9a-fA-F-]{36}'])]
final readonly class OrderTenderRefundController
{
    private const HEADERS=['Cache-Control'=>'private, no-store'];
    public function __construct(private Connection $db,private GiftCardOrderRefund $refunds,private MixedRefundOrchestrator $mixedRefunds){}
    private function authorized(Request $request):bool
    {
        $secret=getenv('GIFT_CARD_RETURNS_INTERNAL_SECRET')?:'';
        return strlen($secret)>=32&&hash_equals($secret,(string)$request->headers->get('X-Gift-Returns-Secret',''));
    }
    #[Route('',methods:['GET'])]
    public function tender(string $id,Request $request):JsonResponse
    {
        if(!$this->authorized($request))return new JsonResponse(['error'=>'Internal authorization required'],403,self::HEADERS);
        if(!Uuid::isValid($id))return new JsonResponse(['error'=>'Invalid order'],400,self::HEADERS);
        $order=$this->db->fetchAssociative('SELECT id FROM shop_orders WHERE id=?',[strtolower($id)]);
        if(!$order)return new JsonResponse(['error'=>'Order not found'],404,self::HEADERS);
        $tender=$this->db->fetchAssociative('SELECT gift_cents,external_cents,provider,status FROM order_tender_allocations WHERE order_id=?',[$order['id']]);
        $reservation=$this->db->fetchOne('SELECT 1 FROM gift_card_reservations WHERE order_id=?',[$order['id']]);
        $kind=!$tender&&!$reservation?'legacy':($tender&&$reservation&&(int)$tender['gift_cents']>0&&(int)$tender['external_cents']===0&&$tender['provider']===null?'gift_card':'unsupported');
        if($tender&&$reservation&&(int)$tender['gift_cents']>0&&(int)$tender['external_cents']>0&&in_array($tender['provider'],['stripe','paypal'],true))$kind='mixed_'.$tender['provider'];
        return new JsonResponse(['order_id'=>$order['id'],'kind'=>$kind],200,self::HEADERS);
    }
    #[Route('/refund',methods:['POST'])]
    public function refund(string $id,Request $request):JsonResponse
    {
        if(!$this->authorized($request))return new JsonResponse(['error'=>'Internal authorization required'],403,self::HEADERS);
        if(getenv('GIFT_CARD_REFUND_ENABLED')!=='1')return new JsonResponse(['error'=>'Gift card refunds disabled'],503,self::HEADERS);
        try{
            $data=$request->toArray();
            if(!is_int($data['cents']??null))throw new \InvalidArgumentException('Invalid amount');
            if(!Uuid::isValid($id))throw new \InvalidArgumentException('Invalid order');
            $operation=(string)$request->headers->get('Idempotency-Key','');
            $tender=$this->db->fetchAssociative('SELECT gift_cents,external_cents,provider FROM order_tender_allocations WHERE order_id=?',[strtolower($id)]);
            if($tender&&(int)$tender['external_cents']>0){
                if(!in_array($tender['provider'],['stripe','paypal'],true)||getenv('ORDER_EXTERNAL_REFUND_ENABLED')!=='1')return new JsonResponse(['error'=>'External refunds disabled'],503,self::HEADERS);
                $result=$this->mixedRefunds->refund($id,$operation,$data['cents']);
                return new JsonResponse($result,in_array($result['status']??null,['refunded','partially_refunded'],true)?200:202,self::HEADERS);
            }
            return new JsonResponse($this->refunds->refund($id,$operation,$data['cents']),200,self::HEADERS);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid refund request'],400,self::HEADERS);}
        catch(\OutOfBoundsException){return new JsonResponse(['error'=>'Order not found'],404,self::HEADERS);}
        catch(\DomainException){return new JsonResponse(['error'=>'Refund requires review'],409,self::HEADERS);}
        catch(\Throwable){return new JsonResponse(['error'=>'Refund unavailable; retry the same operation'],503,self::HEADERS);}
    }
}
