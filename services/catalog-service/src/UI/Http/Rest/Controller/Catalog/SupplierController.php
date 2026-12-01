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
    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page=max(1,min(1000,$request->query->getInt('page',1)));
        $limit=50;
        return new JsonResponse(['items'=>$this->db->fetchAllAssociative('SELECT * FROM catalog_suppliers ORDER BY name,id LIMIT 50 OFFSET '.(($page-1)*$limit)), 'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_suppliers'),'page'=>$page,'limit'=>$limit]);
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
