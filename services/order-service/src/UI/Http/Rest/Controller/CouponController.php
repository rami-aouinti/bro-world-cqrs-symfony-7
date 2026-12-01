<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Commerce\Coupons;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class CouponController {
 public function __construct(private Coupons $coupons){}
 #[Route('/orders/admin/coupons',methods:['GET'])]
 public function list():JsonResponse{return new JsonResponse(['items'=>$this->coupons->list()]);}
 #[Route('/orders/admin/coupons/{code}',methods:['PUT'])]
 public function save(string $code,Request $r):JsonResponse{return new JsonResponse($this->coupons->save($code,$r->toArray()));}
}
