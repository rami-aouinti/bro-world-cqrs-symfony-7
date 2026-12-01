<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class AdminProfilesController
{
    public function __construct(private Connection $db) {}
    #[Route('/users/admin/profiles',methods:['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page=max(1,min(1000,$request->query->getInt('page',1)));
        return new JsonResponse(['items'=>$this->db->fetchAllAssociative('SELECT id,display_name,email,version FROM user_profiles ORDER BY display_name,id LIMIT 50 OFFSET '.(($page-1)*50)),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM user_profiles'),'page'=>$page,'limit'=>50]);
    }
}
