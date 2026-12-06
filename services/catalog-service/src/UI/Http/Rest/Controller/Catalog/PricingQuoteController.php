<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Pricing\ManagePricing;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class PricingQuoteController
{
    public function __construct(private Connection $db,private ManagePricing $pricing){}
    #[Route('/catalog/pricing/{id}/quote',methods:['GET'])]
    public function quote(string $id):JsonResponse
    {
        $headers=['Cache-Control'=>'private, no-store'];
        if(!Uuid::isValid($id))return new JsonResponse(['error'=>'Invalid product ID'],400,$headers);
        $p=$this->db->fetchAssociative('SELECT id,cents,currency FROM catalog_products WHERE id=?',[$id]);
        if(!$p)return new JsonResponse(['error'=>'Product not found'],404,$headers);
        $now=gmdate('Y-m-d H:i:s');
        return new JsonResponse($this->pricing->effective($p,$now)+['quoted_at'=>str_replace(' ','T',$now).'Z'],200,$headers);
    }
}
