<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Notification\Application\{CommandHandler,QueryHandler,SendNotification};
use App\Notification\Domain\NotificationFactory;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\SecurityBundle\Security;
final readonly class NotificationController {
 public function __construct(private CommandHandler $commands,private QueryHandler $queries,private Security $security,private Connection $db){}
 private function actor():string{return hash('sha256',$this->security->getUser()?->getUserIdentifier()??throw new \LogicException('Unauthorized'));}
 #[Route('/notifications/{id}',methods:['PUT'])]
 public function send(string $id,Request $r):JsonResponse{
  try{$data=$r->toArray();if(isset($data['cart_recovery_id'])&&($data['cart_recovery_id']!==$id||!$this->security->isGranted('ROLE_PLATFORM_ADMIN')))return new JsonResponse(['error'=>'Forbidden'],403);if(isset($data['newsletter_delivery_id'])&&$data['newsletter_delivery_id']!==$id)throw new \InvalidArgumentException('Invalid delivery id');return new JsonResponse(($this->commands)(new SendNotification($id,$this->actor(),NotificationFactory::create($data))),202);}catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>'Invalid notification request'],400);}catch(\DomainException){return new JsonResponse(['error'=>'Idempotency conflict'],409);}
 }
 #[Route('/notifications/{id}',methods:['GET'])]
 public function get(string $id):JsonResponse{$row=$this->queries->get($id,$this->actor());return new JsonResponse($row??['error'=>'Not found'],$row?200:404);}
 #[Route('/notifications',methods:['GET'])]
 public function list(Request $r):JsonResponse{return new JsonResponse(['items'=>$this->queries->list($this->actor(),max(1,min(1000,$r->query->getInt('page',1))))]);}
 #[Route('/internal/notification/metrics',methods:['GET'])]
 public function metrics():Response{
  $lines=['# TYPE notification_jobs gauge'];foreach(['email','push'] as $c)foreach(['queued','processing','sent','failed'] as $s){$count=$this->db->fetchOne('SELECT COUNT(*) FROM notifications WHERE channel=? AND status=?',[$c,$s]);$lines[]='notification_jobs{channel="'.$c.'",status="'.$s.'"} '.$count;}
  $lines[]='# TYPE notification_events_total counter';foreach(['queued','processing','retry_scheduled','sent','failed'] as $e){$lines[]='notification_events_total{event="'.$e.'"} '.$this->db->fetchOne('SELECT COUNT(*) FROM notification_events WHERE event_type=?',[$e]);}
  return new Response(implode("\n",$lines)."\n",200,['Content-Type'=>'text/plain; version=0.0.4']);
 }
}
