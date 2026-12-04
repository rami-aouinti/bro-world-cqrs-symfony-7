<?php
declare(strict_types=1);
namespace Tests;
use App\Procurement\Domain\ReceiptLines;
use PHPUnit\Framework\TestCase;
final class ReceiptLinesTest extends TestCase
{
    public function testQuantity(): void
    {
        $id='11111111-1111-4111-8111-111111111111';
        self::assertSame([$id=>3],ReceiptLines::normalize([['product_id'=>$id,'quantity'=>3]]));
    }
    public function testDuplicateRejected(): void
    {
        $line=['product_id'=>'11111111-1111-4111-8111-111111111111','quantity'=>1];
        $this->expectException(\InvalidArgumentException::class);
        ReceiptLines::normalize([$line,$line]);
    }
}
