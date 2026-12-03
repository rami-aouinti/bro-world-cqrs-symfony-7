<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Application\Query;
use App\Catalog\Application\Query\{ProductFilterExpression,ProductPageQuery};
use PHPUnit\Framework\TestCase;
final class ProductFilterExpressionTest extends TestCase
{
    public function testNestedGroupsCompileToBoundParameters():void
    {
        $node=['logic'=>'or','rules'=>[
            ['field'=>'status','op'=>'eq','value'=>'published'],
            ['logic'=>'and','rules'=>[['field'=>'cents','op'=>'gte','value'=>100],['field'=>'cents','op'=>'lte','value'=>500]]]
        ]];
        new ProductPageQuery(currency:'EUR',expression:$node);
        $params=[];
        self::assertSame('(status = ? OR (cents >= ? AND cents <= ?))',ProductFilterExpression::sql($node,$params));
        self::assertSame(['published',100,500],$params);
        self::assertSame(1,ProductFilterExpression::elastic($node)['bool']['minimum_should_match']);
    }
    public function testRejectsUnlistedField():void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ProductPageQuery(expression:['field'=>'password','op'=>'eq','value'=>'x']);
    }
    public function testPriceRequiresCurrency():void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ProductPageQuery(expression:['field'=>'cents','op'=>'gte','value'=>10]);
    }
}
