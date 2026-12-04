<?php
declare(strict_types=1);
namespace Tests;
use App\Recommendation\Domain\PaidProductUnits;
use PHPUnit\Framework\TestCase;
final class PaidProductUnitsTest extends TestCase
{
    public function testAggregatesDuplicateLinesInStableOrder(): void
    {
        $a='11111111-1111-4111-8111-111111111111';
        $b='22222222-2222-4222-8222-222222222222';
        self::assertSame([$a=>4,$b=>2],PaidProductUnits::fromLines([
            ['productId'=>$b,'units'=>2],['productId'=>$a,'units'=>1],['productId'=>$a,'units'=>3],
        ]));
        self::assertSame([$a=>1],PaidProductUnits::fromLines([['productId'=>$a,'units'=>1]]));
    }
    public function testInvalidQuantity(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PaidProductUnits::fromLines([['productId'=>'11111111-1111-4111-8111-111111111111','units'=>0]]);
    }
}
