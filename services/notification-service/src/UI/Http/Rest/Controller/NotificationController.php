<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Notification\Application\{CommandHandler,QueryHandler,SendNotification};
use App\Notification\Domain\NotificationFactory;
use App\Notification\Infrastructure\DeliveryMetrics;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\{JsonResponse,Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\SecurityBundle\Security;
final readonly class NotificationController {
 public function __construct(private CommandHandler $commands,private QueryHandler $queries,private Security $security,private DeliveryMetrics $deliveryMetrics,private bool $smsEnabled=false){}
 private function actor():string{return hash('sha256',$this->security->getUser()?->getUserIdentifier()??throw new \LogicException('Unauthorized'));}
 #[Route('/notifications/{id}',methods:['PUT'])]
 public function send(string $id,Request $r):JsonResponse{
  try{$data=$r->toArray();if(($data['channel']??null)==='sms'&&!$this->security->isGranted('ROLE_PLATFORM_ADMIN'))return new JsonResponse(['error'=>'Forbidden'],403);if(isset($data['cart_recovery_id'])&&($data['cart_recovery_id']!==$id||!$this->security->isGranted('ROLE_PLATFORM_ADMIN')))return new JsonResponse(['error'=>'Forbidden'],403);if(isset($data['newsletter_delivery_id'])&&$data['newsletter_delivery_id']!==$id)throw new \InvalidArgumentException('Invalid delivery id');return new JsonResponse(($this->commands)(new SendNotification($id,$this->actor(),NotificationFactory::create($data,false,$this->smsEnabled))),202);}catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>'Invalid notification request'],400);}catch(\DomainException){return new JsonResponse(['error'=>'Idempotency conflict'],409);}
 }
 #[Route('/notifications/{id}',methods:['GET'])]
 public function get(string $id):JsonResponse{$row=$this->queries->get($id,$this->actor());return new JsonResponse($row??['error'=>'Not found'],$row?200:404);}
 #[Route('/notifications',methods:['GET'])]
 public function list(Request $r):JsonResponse{return new JsonResponse(['items'=>$this->queries->list($this->actor(),max(1,min(1000,$r->query->getInt('page',1))))]);}
 #[Route('/internal/notification/metrics',methods:['GET'])]
 public function metrics():Response{
  try {
   return new Response($this->deliveryMetrics->render(),200,['Content-Type'=>'text/plain; version=0.0.4; charset=utf-8','Cache-Control'=>'no-store']);
  } catch (Exception) {
   return new Response("Metrics unavailable\n",503,['Content-Type'=>'text/plain','Cache-Control'=>'no-store']);
  }
 }
}
