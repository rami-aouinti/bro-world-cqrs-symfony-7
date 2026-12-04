<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class CustomerPointsController
{
    public function __construct(private Connection $db) {}
    #[Route('/loyalty/me/points',methods:['GET'])]
    public function points(Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        $owner=hash('sha256',$user->issuer."\n".$user->subject);
        $page=max(1,min(1000,$request->query->getInt('page',1)));
        return $this->db->transactional(function () use ($owner,$page): JsonResponse {
            $balance=(int)$this->db->fetchOne('SELECT COALESCE(SUM(points),0) FROM loyalty_order_points WHERE owner_hash=?',[$owner]);
            $total=(int)$this->db->fetchOne('SELECT COUNT(*) FROM loyalty_points_ledger WHERE owner_hash=?',[$owner]);
            $items=$this->db->fetchAllAssociative('SELECT id,order_id,delta,points_after,created_at FROM loyalty_points_ledger WHERE owner_hash=? ORDER BY id DESC LIMIT 20 OFFSET '.(($page-1)*20),[$owner]);
            return new JsonResponse(['balance'=>$balance,'items'=>$items,'total'=>$total,'page'=>$page,'limit'=>20],200,['Cache-Control'=>'private, no-store']);
        });
    }
}
