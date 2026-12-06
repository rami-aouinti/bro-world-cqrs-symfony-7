<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller\Catalog;

use App\Catalog\Application\Bundles\ManageBundles;
use App\Catalog\Application\Pricing\ManagePricing;
use App\Catalog\Infrastructure\ReadModel\PublicProductBatch;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final readonly class CheckoutPricingController
{
    public function __construct(
        private Connection $db,
        private PublicProductBatch $batch,
        private ManagePricing $pricing,
        private ManageBundles $bundles,
    ) {}

    #[Route('/catalog/public/products/checkout-pricing', methods: ['POST'], priority: 20)]
    public function quote(Request $request): JsonResponse
    {
        $headers = ['Cache-Control'=>'no-store'];
        try {
            $input = $request->toArray();
        } catch (\Symfony\Component\HttpFoundation\Exception\JsonException) {
            return new JsonResponse(['error'=>'Invalid product IDs'],400,$headers);
        }
        $ids = $input['ids'] ?? null;
        if (!is_array($ids) || !array_is_list($ids) || count($ids)<1 || count($ids)>10) {
            return new JsonResponse(['error'=>'Expected 1-10 product IDs'],400,$headers);
        }
        foreach ($ids as $id) {
            if (!is_string($id) || !Uuid::isValid($id)) {
                return new JsonResponse(['error'=>'Invalid product ID'],400,$headers);
            }
        }
        $ids = array_map('strtolower',$ids);
        if (count(array_unique($ids)) !== count($ids)) {
            return new JsonResponse(['error'=>'Duplicate product ID'],400,$headers);
        }
        $items = $this->db->transactional(function () use ($ids): ?array {
            $now = gmdate('Y-m-d H:i:s');
            $in = implode(',',array_fill(0,count($ids),'?'));
            $rows = $this->db->fetchAllAssociative(
                "SELECT id,name,cents,currency FROM catalog_products WHERE status='published' AND id IN ($in)",$ids
            );
            $byId = array_column($rows,null,'id');
            if (count($byId)!==count($ids)) return null;
            $groups = $this->batch->load($ids,$now,true);
            $definitions = $this->bundles->publicDefinitions(array_column($rows,'currency','id'));
            $result = [];
            foreach ($ids as $id) {
                if (!isset($byId[$id])) return null;
                $p = $byId[$id];
                $g = $groups[$id];
                $p['categories'] = $g['categories'] ?? [];
                $p['brand_details'] = $g['brands'][0] ?? null;
                $p['price_tiers'] = array_map(static fn(array $r):array=>[
                    'min_quantity'=>(int)$r['min_quantity'],'cents'=>(int)$r['cents']
                ],$g['tiers']??[]);
                $p['bundle'] = $definitions[$id];
                $result[] = $this->pricing->applyPromotions($p,$g['promotions']??[]);
            }
            return $result;
        });
        if ($items===null) return new JsonResponse(['error'=>'Product not found'],404,$headers);
        return new JsonResponse(['items'=>$items],200,$headers);
    }
}
