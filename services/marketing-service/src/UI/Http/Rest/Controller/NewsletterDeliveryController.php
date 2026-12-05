<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Marketing\Infrastructure\NewsletterDelivery;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
// Exact route and method authorized in security.yaml.
final readonly class NewsletterDeliveryController {
 public function __construct(private NewsletterDelivery $delivery){}
 #[Route('/marketing/admin/newsletter/delivery-check/{id}',methods:['POST'])]
 public function check(string $id,Request $r):JsonResponse{
  $headers=['Cache-Control'=>'no-store'];
  try{$data=$r->toArray();if(!\Ramsey\Uuid\Uuid::isValid($id)||!is_string($data['recipient']??null))return new JsonResponse(['error'=>'Invalid request'],400,$headers);
   return new JsonResponse(['eligible'=>$this->delivery->eligible($id,$data['recipient'])],200,$headers);
  }catch(\RuntimeException){return new JsonResponse(['error'=>'Consent check unavailable'],503,$headers);}
 }
}
