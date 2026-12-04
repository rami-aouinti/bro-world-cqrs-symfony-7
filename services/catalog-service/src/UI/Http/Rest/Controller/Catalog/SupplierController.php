<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;

#[Route('/catalog/suppliers')]
final readonly class SupplierController
{
    public function __construct(private Connection $db) {}
    #[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_PLATFORM_ADMIN')]
    #[Route('/references', methods: ['GET'], priority: 30)]
    public function references(Request $request): JsonResponse
    {
        $ids=explode(',',(string)$request->query->get('ids',''));
        $headers=['Cache-Control'=>'private, no-store'];
        if(count($ids)>100||array_filter($ids,static fn($id)=>!\Ramsey\Uuid\Uuid::isValid($id)))return new JsonResponse(['error'=>'Invalid reference IDs'],400,$headers);
        $ids=array_values(array_unique(array_map('strtolower',$ids)));
        return new JsonResponse(['items'=>$this->db->fetchAllAssociative('SELECT id,name FROM catalog_suppliers WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids)],200,$headers);
    }
    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page=$request->query->getInt('page',1);
        $limit=$request->query->getInt('limit',50);
        $term=trim((string)$request->query->get('q',''));
        if($page<1||$limit<1||$limit>100||$page>intdiv(10000,$limit)||mb_strlen($term)>100)throw new \InvalidArgumentException('Invalid supplier pagination or search');
        $order=match($request->query->get('sort','name')){'name'=>'name ASC,id ASC','name_desc'=>'name DESC,id ASC','email'=>'email ASC,id ASC','email_desc'=>'email DESC,id ASC',default=>throw new \InvalidArgumentException('Invalid supplier sort')};
        $where='';$params=[];
        if($term!==''){
            $pattern='%'.strtr($term,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $where=" WHERE (name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!')";
            $params=[$pattern,$pattern,$pattern];
        }
        $items=$this->db->fetchAllAssociative('SELECT id,name,email,phone FROM catalog_suppliers'.$where.' ORDER BY '.$order.' LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),$params);
        return new JsonResponse(['items'=>$items,'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_suppliers'.$where,$params),'page'=>$page,'limit'=>$limit]);
    }
    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $id=Uuid::uuid4()->toString();
        $this->db->insert('catalog_suppliers',['id'=>$id]+$this->input($request));
        return new JsonResponse(['id'=>$id],201);
    }
    #[Route('/{id}', methods: ['PUT'])]
    public function update(string $id,Request $request): JsonResponse
    {
        if (!Uuid::isValid($id) || !$this->db->fetchOne('SELECT id FROM catalog_suppliers WHERE id=?',[$id])) { return new JsonResponse(['error'=>'Supplier not found'],404); }
        $this->db->update('catalog_suppliers',$this->input($request),['id'=>$id]);
        return new JsonResponse(null,204);
    }
    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        if ($this->db->fetchOne('SELECT supplier_id FROM catalog_product_suppliers WHERE supplier_id=? LIMIT 1',[$id])) { return new JsonResponse(['error'=>'Remove product supplier relations first'],409); }
        if (!Uuid::isValid($id) || !$this->db->delete('catalog_suppliers',['id'=>$id])) { return new JsonResponse(['error'=>'Supplier not found'],404); }
        return new JsonResponse(null,204);
    }
    private function input(Request $request): array
    {
        $d=$request->toArray();
        $name=$d['name']??null; $email=$d['email']??null; $phone=$d['phone']??null;
        if (!is_string($name)||trim($name)===''||mb_strlen($name)>160 || ($email!==null&&(!is_string($email)||strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL))) || ($phone!==null&&(!is_string($phone)||mb_strlen($phone)>60))) { throw new \InvalidArgumentException('Invalid supplier name, email or phone.'); }
        return ['name'=>trim($name),'email'=>$email,'phone'=>$phone];
    }
}
