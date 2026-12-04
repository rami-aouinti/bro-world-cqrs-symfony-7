<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class AdminProfilesController
{
    public function __construct(private Connection $db) {}
    #[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_PLATFORM_ADMIN')]
    #[Route('/users/admin/profiles/references', methods: ['GET'], priority: 30)]
    public function references(Request $request): JsonResponse
    {
        $ids=explode(',',(string)$request->query->get('ids',''));
        $headers=['Cache-Control'=>'private, no-store'];
        if(count($ids)>100||array_filter($ids,static fn($id)=>!\Ramsey\Uuid\Uuid::isValid($id)))return new JsonResponse(['error'=>'Invalid reference IDs'],400,$headers);
        $ids=array_values(array_unique(array_map('strtolower',$ids)));
        return new JsonResponse(['items'=>$this->db->fetchAllAssociative('SELECT id,display_name FROM user_profiles WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids)],200,$headers);
    }
    #[Route('/users/admin/profiles',methods:['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page=$request->query->getInt('page',1);
        $limit=$request->query->getInt('limit',50);
        $term=trim((string)$request->query->get('q',''));
        if($page<1||$limit<1||$limit>100||$page>intdiv(10000,$limit)||mb_strlen($term)>100)return new JsonResponse(['error'=>'Invalid pagination or search'],400);
        $order=match($request->query->get('sort','name')){'name'=>'display_name ASC,id ASC','name_desc'=>'display_name DESC,id DESC','email'=>'email ASC,id ASC','email_desc'=>'email DESC,id DESC',default=>null};
        if($order===null)return new JsonResponse(['error'=>'Invalid sort'],400);
        $where='';$params=[];
        if($term!==''){
            $pattern='%'.strtr($term,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $where=" WHERE (display_name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
            $params=[$pattern,$pattern];
        }
        $items=$this->db->fetchAllAssociative('SELECT id,display_name,email,version FROM user_profiles'.$where.' ORDER BY '.$order.' LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),$params);
        return new JsonResponse(['items'=>$items,'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM user_profiles'.$where,$params),'page'=>$page,'limit'=>$limit],200,['Cache-Control'=>'private, no-store']);
    }
}
