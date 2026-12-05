<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Application\MappingRules;
use PHPUnit\Framework\TestCase;
final class MappingRulesTest extends TestCase
{
    public function testMappingPreservesIdentity():void
    {
        $rules=MappingRules::defaults();$rules[1]['transform']='uppercase';
        $row=['external_id'=>'abc','sku'=>'SKU','name'=>' jacket ','stock'=>4,'active'=>true,'updated_at'=>null];
        $result=MappingRules::apply($row,$rules);
        self::assertSame('abc',$result['external_id']);self::assertSame('SKU',$result['sku']);self::assertSame(' JACKET ',$result['name']);
    }
    public function testSkuCannotBeRemapped():void
    {
        $rules=MappingRules::defaults();$rules[0]['source']='name';
        $this->expectException(\InvalidArgumentException::class);MappingRules::validate($rules);
    }
}
