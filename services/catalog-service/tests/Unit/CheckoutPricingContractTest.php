<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Catalog\Application\Bundles\ManageBundles;
use App\Catalog\Application\Pricing\ManagePricing;
use App\Catalog\Infrastructure\ReadModel\PublicProductBatch;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use UI\Http\Rest\Controller\Catalog\CheckoutPricingController;

final class CheckoutPricingContractTest extends TestCase
{
    private const A='00000000-0000-4000-8000-000000000001';
    private const B='00000000-0000-4000-8000-000000000002';
    private const C='00000000-0000-4000-8000-000000000003';

    private function controller(Connection $db): CheckoutPricingController
    {
        return new CheckoutPricingController($db,new PublicProductBatch($db),new ManagePricing($db),new ManageBundles($db));
    }

    private function request(array $ids): Request
    {
        return Request::create('/catalog/public/products/checkout-pricing','POST',[],[],[],['CONTENT_TYPE'=>'application/json'],json_encode(['ids'=>$ids],JSON_THROW_ON_ERROR));
    }

    public function testPricingBatchUsesSixReadsAndPreservesContract(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::once())->method('transactional')->willReturnCallback(static fn(callable $fn)=>$fn($db));
        $db->expects(self::exactly(6))->method('fetchAllAssociative')->willReturnCallback(static function(string $sql,array $params):array{
            return match(true){
                str_contains($sql,'FROM catalog_products WHERE')=>[
                    ['id'=>self::B,'name'=>'Bundle','cents'=>2000,'currency'=>'EUR'],
                    ['id'=>self::A,'name'=>'Single','cents'=>1000,'currency'=>'EUR'],
                ],
                str_contains($sql,'FROM catalog_product_categories')=>[['product_id'=>self::A,'id'=>'category','slug'=>'cat','name'=>'Category']],
                str_contains($sql,'FROM catalog_product_brands')=>[['product_id'=>self::A,'id'=>'brand','slug'=>'brand','name'=>'Brand']],
                str_contains($sql,'FROM catalog_price_tiers')=>[['product_id'=>self::A,'min_quantity'=>'3','cents'=>'700']],
                str_contains($sql,'FROM catalog_promotions')=>[
                    ['product_id'=>self::A,'id'=>'promo','name'=>'Sale','kind'=>'fixed','amount'=>200,'ends_at'=>'2027-01-01 00:00:00','currency'=>'EUR'],
                    ['product_id'=>self::A,'id'=>'wrong-currency','name'=>'Other','kind'=>'fixed','amount'=>900,'ends_at'=>'2027-01-01 00:00:00','currency'=>'USD'],
                ],
                str_contains($sql,'FROM catalog_bundle_components')=>[
                    ['bundle_id'=>self::B,'id'=>self::A,'name'=>'Single','quantity'=>'2','status'=>'published','currency'=>'EUR'],
                    ['bundle_id'=>self::B,'id'=>self::C,'name'=>'Unavailable','quantity'=>'1','status'=>'archived','currency'=>'EUR'],
                ],
                default=>throw new \LogicException('Unexpected enrichment query: '.$sql),
            };
        });
        $response=$this->controller($db)->quote($this->request([self::A,self::B]));
        self::assertSame(200,$response->getStatusCode());
        self::assertStringContainsString('no-store',(string)$response->headers->get('Cache-Control'));
        $items=json_decode($response->getContent(),true,512,JSON_THROW_ON_ERROR)['items'];
        self::assertSame([self::A,self::B],array_column($items,'id'));
        self::assertSame(800,$items[0]['cents']);
        self::assertSame(1000,$items[0]['base_cents']);
        self::assertSame('promo',$items[0]['promotion']['id']);
        self::assertSame([['min_quantity'=>3,'cents'=>700]],$items[0]['price_tiers']);
        self::assertSame('brand',$items[0]['brand_details']['id']);
        self::assertSame('category',$items[0]['categories'][0]['id']);
        self::assertNull($items[0]['bundle']);
        self::assertFalse($items[1]['bundle']['configuration_available']);
        self::assertSame([['id'=>self::A,'name'=>'Single','quantity'=>2]],$items[1]['bundle']['components']);
    }

    public function testMissingProductRejectsEntireBatch(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn(callable $fn)=>$fn($db));
        $db->expects(self::once())->method('fetchAllAssociative')->willReturn([]);
        self::assertSame(404,$this->controller($db)->quote($this->request([self::A]))->getStatusCode());
    }

    public function testDuplicateIdsAreRejectedBeforeDatabaseAccess(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        self::assertSame(400,$this->controller($db)->quote($this->request([self::A,self::A]))->getStatusCode());
    }

    public function testOversizedBatchIsRejectedBeforeDatabaseAccess(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        self::assertSame(400,$this->controller($db)->quote($this->request(array_fill(0,11,self::A)))->getStatusCode());
    }
}
