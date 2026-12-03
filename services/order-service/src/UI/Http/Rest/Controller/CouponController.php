<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Commerce\Coupons;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class CouponController {
 public function __construct(private Coupons $coupons){}
 #[Route('/orders/admin/coupons',methods:['GET'],priority:30)]
 public function list(Request $r):JsonResponse{
  $q=$r->query;$active=$q->get('active');
  if($active!==null&&!in_array($active,['0','1'],true))return new JsonResponse(['error'=>'Invalid active filter'],400);
  try{
   return new JsonResponse($this->coupons->page($q->getInt('page',1),$q->getInt('limit',100),trim((string)$q->get('q','')),$active===null?null:$active==='1',$q->get('currency'),(string)$q->get('sort','code')),200,['Cache-Control'=>'private, no-store']);
  }catch(\InvalidArgumentException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
 }
 #[Route('/orders/admin/coupons/{code}',methods:['PUT'],priority:30)]
 public function save(string $code,Request $r):JsonResponse{return new JsonResponse($this->coupons->save($code,$r->toArray()));}
}
