<?php
declare(strict_types=1);
namespace Tests;
use App\Recommendation\Domain\CoPurchasePairs;
use PHPUnit\Framework\TestCase;

final class CoPurchasePairsTest extends TestCase
{
    public function testUniqueDirectionalPairs(): void
    {
        $a='11111111-1111-4111-8111-111111111111';
        $b='22222222-2222-4222-8222-222222222222';
        self::assertSame([[$a,$b],[$b,$a]],CoPurchasePairs::fromLines([
            ['productId'=>$b,'units'=>2],['productId'=>$a,'units'=>1],['productId'=>$a,'units'=>3],
        ]));
        self::assertSame([],CoPurchasePairs::fromLines([['productId'=>$a,'units'=>2]]));
    }

    public function testInvalidLine(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CoPurchasePairs::fromLines([['productId'=>'invalid','units'=>1]]);
    }
}
