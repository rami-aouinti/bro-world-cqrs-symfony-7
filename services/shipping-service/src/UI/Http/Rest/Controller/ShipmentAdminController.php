<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Shipping\Provider\ShipmentTrackingProviderRegistry;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
final readonly class ShipmentAdminController
{
    public function __construct(private Connection $db,private ShipmentTrackingProviderRegistry $tracking) {}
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
