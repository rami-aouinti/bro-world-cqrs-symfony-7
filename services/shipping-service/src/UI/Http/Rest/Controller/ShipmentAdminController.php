<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Shipping\Messaging\{ShipmentEventInboxHandler, ShipmentEventReceived};
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use App\Shipping\Provider\ShipmentTrackingProviderRegistry;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
final readonly class ShipmentAdminController
{
    public function __construct(private Connection $db,private ShipmentTrackingProviderRegistry $tracking, private ShipmentEventInboxHandler $handler) {}
    #[Route('/shipments/admin/{orderId}',methods:['PUT'])]
    public function create(string $orderId,Request $request):JsonResponse {
        if(!Uuid::isValid($orderId)) return new JsonResponse(['error'=>'Invalid order ID'],400);
        try { $data=$request->toArray(); } catch(\Throwable) { return new JsonResponse(['error'=>'Invalid JSON payload'],400); }
        $carrier=$data['carrier']??null; $tracking=$data['tracking_number']??null; $address=$data['shipping_address']??null;
        if(($carrier!==null&&(!is_string($carrier)||mb_strlen($carrier)>80))||($tracking!==null&&(!is_string($tracking)||mb_strlen($tracking)>120))||($address!==null&&!is_array($address))) return new JsonResponse(['error'=>'Invalid shipment data'],400);
        $now=gmdate('Y-m-d H:i:s.u'); $id=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:shipment:'.$orderId)->toString();
        try {
            $this->db->transactional(function()use($id,$orderId,$carrier,$tracking,$address,$now):void {
                $this->db->executeStatement("INSERT INTO shipments(id,order_id,status,carrier,tracking_number,shipping_address,created_at,updated_at) VALUES(?,?, 'preparing',?,?,?,?,?) ON DUPLICATE KEY UPDATE order_id=VALUES(order_id)",[$id,strtolower($orderId),$carrier?trim($carrier):null,$tracking?trim($tracking):null,$address?json_encode($address,JSON_THROW_ON_ERROR):null,$now,$now]);
                $this->db->executeStatement("UPDATE shipment_outbox o INNER JOIN shipment_events e ON e.id=o.event_id SET o.published_at=NULL,o.last_error=NULL WHERE e.order_id=? AND e.processing_status='deferred'",[strtolower($orderId)]);
            });
            return $this->read($orderId);
        } catch(\Throwable) { return new JsonResponse(['error'=>'Shipment could not be created'],503); }
    }
    #[Route('/shipments/admin/{orderId}/transition', methods: ['POST'])]
    public function transition(string $orderId, Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        if (!Uuid::isValid($orderId)) return new JsonResponse(['error'=>'Invalid order ID'],400);
        try {
            $input = $request->toArray();
        } catch (\Symfony\Component\HttpFoundation\Exception\JsonException) {
            return new JsonResponse(['error'=>'Invalid JSON payload'],400);
        }
        $status = $input['status'] ?? null;
        $carrier = $input['carrier'] ?? null;
        $tracking = $input['tracking_number'] ?? null;
        $allowedCarriers = ['DHL', 'DPD', 'UPS', 'GLS', 'HERMES'];
        if (!in_array($status, ['shipped', 'delivered'], true) || ($status === 'shipped' &&
            (!is_string($carrier) || !in_array(strtoupper(trim($carrier)), $allowedCarriers, true) ||
            !is_string($tracking) || trim($tracking) === '' || strlen(trim($tracking)) > 120))) {
            return new JsonResponse(['error'=>'Invalid transition, carrier or tracking number'],400);
        }

        $orderId = strtolower($orderId);
        if (!$this->db->fetchOne('SELECT 1 FROM shipments WHERE order_id=?', [$orderId])) {
            return new JsonResponse(['error'=>'Shipment not found'],404);
        }
        $carrier = $status === 'shipped' ? strtoupper(trim($carrier)) : null;
        $tracking = $status === 'shipped' ? trim($tracking) : null;
        $id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:admin-shipment:'.$orderId.':'.$status)->toString();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $payload = ['order_id'=>$orderId, 'event_type'=>'shipment.'.$status, 'carrier'=>$carrier, 'tracking_number'=>$tracking, 'actor_id'=>$user->subject];
        $hash = hash('sha256', json_encode([$orderId,$status,$carrier,$tracking], JSON_THROW_ON_ERROR));
        try {
            $this->db->transactional(function () use ($id,$orderId,$status,$now,$payload,$hash): void {
                $at = $now->format('Y-m-d H:i:s.u');
                $this->db->executeStatement(
                    "INSERT INTO shipment_events(id,order_id,source,external_event_id,event_type,occurred_at,received_at,payload_hash,payload,processing_status)
                     VALUES(?,?,'admin',?,?,?,?,?,?,'pending') ON DUPLICATE KEY UPDATE id=id",
                    [$id,$orderId,$id,'shipment.'.$status,$at,$at,$hash,json_encode($payload,JSON_THROW_ON_ERROR)],
                );
                $event = $this->db->fetchAssociative('SELECT payload_hash,processing_status FROM shipment_events WHERE id=? FOR UPDATE', [$id]);
                if (!$event || !hash_equals((string) $event['payload_hash'], $hash)) {
                    throw new \DomainException('This transition has already been recorded with different details.');
                }
                if ($event['processing_status'] !== 'applied') {
                    ($this->handler)(new ShipmentEventReceived($id));
                    if ($this->db->fetchOne('SELECT processing_status FROM shipment_events WHERE id=?', [$id]) !== 'applied') {
                        throw new \DomainException('Shipment transition is currently unavailable.');
                    }
                }
            });
        } catch (\DomainException $error) {
            return new JsonResponse(['error'=>$error->getMessage()],409);
        }

        return $this->read($orderId);
    }

    #[Route('/shipments/admin/{orderId}',methods:['GET'])]
    public function read(string $orderId):JsonResponse {
        if(!Uuid::isValid($orderId)) return new JsonResponse(['error'=>'Invalid order ID'],400);
        $row=$this->db->fetchAssociative('SELECT * FROM shipments WHERE order_id=?',[strtolower($orderId)]);
        if(!$row) return new JsonResponse(['error'=>'Shipment not found'],404);
        $row['shipping_address']=$row['shipping_address']?json_decode($row['shipping_address'],true,512,JSON_THROW_ON_ERROR):null;
        $row['tracking_url']=$this->tracking->trackingUrl($row['carrier'],$row['tracking_number']);
        $row['events']=$this->db->fetchAllAssociative('SELECT id,source,event_type,occurred_at,received_at,processing_status,processing_error,processed_at FROM shipment_events WHERE order_id=? ORDER BY received_at DESC,id DESC',[$row['order_id']]);
        return new JsonResponse($row);
    }
}
