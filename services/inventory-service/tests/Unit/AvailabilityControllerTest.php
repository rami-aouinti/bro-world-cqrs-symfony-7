<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\Inventory\Domain\Repository\StockRepository;
use App\Inventory\Domain\Stock;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use UI\Http\Rest\Controller\Inventory\PublicAvailabilityController;
use UI\Http\Rest\Controller\Inventory\StockStateController;

final class AvailabilityControllerTest extends TestCase
{
    private const A='b5047184-fd2a-5a02-a9a5-717696dfc2c6';
    private const B='0446fe02-a9af-5f57-a886-22e744cf5e72';

    public function testPublicLookupCapsCapacityAndReturnsMissingAsZero():void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchAllAssociative')->with(self::stringContains('product_id IN (?,?)'),[self::A,self::B])
            ->willReturn([['product_id'=>self::A,'available'=>'10000','closed'=>'0']]);
        $response=(new PublicAvailabilityController($db))->list(Request::create('/?ids='.self::A.','.self::B));
        self::assertSame(200,$response->getStatusCode());
        self::assertSame(['items'=>[['id'=>self::A,'available'=>9900],['id'=>self::B,'available'=>0]]],json_decode($response->getContent(),true));
    }

    public function testPublicLookupRejectsInvalidIdsWithoutDatabaseRead():void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchAllAssociative');
        self::assertSame(400,(new PublicAvailabilityController($db))->list(Request::create('/?ids=invalid'))->getStatusCode());
    }

    public function testAuthoritativeLookupReadsAggregateIncludingReservations():void
    {
        $stock=Stock::open(self::A);
        $stock->receive(10);
        $stock->reserve(self::B,3);
        $repo=$this->createMock(StockRepository::class);
        $repo->expects(self::once())->method('get')->with(self::A)->willReturn($stock);
        $request=Request::create('/','POST',[],[],[],['CONTENT_TYPE'=>'application/json'],json_encode(['ids'=>[self::A]]));
        $response=(new StockStateController($repo))->batch($request);
        self::assertSame(200,$response->getStatusCode());
        self::assertSame(['items'=>[['id'=>self::A,'available'=>7,'closed'=>false]]],json_decode($response->getContent(),true));
    }

    public function testAuthoritativeLookupRejectsDuplicatesBeforeReading():void
    {
        $repo=$this->createMock(StockRepository::class);
        $repo->expects(self::never())->method('get');
        $request=Request::create('/','POST',[],[],[],['CONTENT_TYPE'=>'application/json'],json_encode(['ids'=>[self::A,strtoupper(self::A)]]));
        self::assertSame(400,(new StockStateController($repo))->batch($request)->getStatusCode());
    }
}
