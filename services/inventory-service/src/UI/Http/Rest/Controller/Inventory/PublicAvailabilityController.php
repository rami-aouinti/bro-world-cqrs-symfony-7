<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Inventory;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;

final readonly class PublicAvailabilityController
{
    public function __construct(private Connection $db) {}

    #[Route('/inventory/public/availability', methods:['GET'])]
    public function list(Request $request): JsonResponse
    {
        $headers=['Cache-Control'=>'no-store'];
        $ids=explode(',',strtolower($request->query->getString('ids')));
        if(count($ids)>50 || array_filter($ids,static fn(string $id):bool=>!Uuid::isValid($id))){
            return new JsonResponse(['error'=>'Expected 1 to 50 valid product IDs'],400,$headers);
        }
        $ids=array_values(array_unique($ids));
        $in=implode(',',array_fill(0,count($ids),'?'));
        $rows=$this->db->fetchAllAssociative("SELECT product_id,on_hand-reserved AS available,closed FROM inventory_stock WHERE product_id IN ($in)",$ids);
        $items=[];
        foreach($rows as $row){
            $items[$row['product_id']]=['id'=>$row['product_id'],'available'=>(bool)$row['closed']?0:max(0,min(9900,(int)$row['available']))];
        }
        return new JsonResponse(['items'=>array_map(static fn(string $id):array=>$items[$id]??['id'=>$id,'available'=>0],$ids)],200,$headers);
    }
}
