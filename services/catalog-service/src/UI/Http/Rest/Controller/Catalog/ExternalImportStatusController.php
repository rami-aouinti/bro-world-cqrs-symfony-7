<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class ExternalImportStatusController
{
    public function __construct(private Connection $db){}
    #[Route('/catalog/integrations/imports/{eventId}',methods:['GET'])]
    public function status(string $eventId):JsonResponse
    {
        if(!Uuid::isValid($eventId))return new JsonResponse(['error'=>'Invalid event ID'],400);
        $row=$this->db->fetchAssociative('SELECT event_id,connection_id,external_id,product_id,sku FROM catalog_external_products WHERE event_id=?',[$eventId]);
        return new JsonResponse($row?['status'=>'imported',...$row]:['status'=>'not_confirmed'],200,['Cache-Control'=>'no-store']);
    }
}
