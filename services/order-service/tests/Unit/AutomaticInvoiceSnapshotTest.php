<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Commerce\Billing\AutomaticInvoiceSnapshot;
use PHPUnit\Framework\TestCase;
final class AutomaticInvoiceSnapshotTest extends TestCase
{
    public function testConfiguredSnapshotConservesGross(): void
    {
        $party=['name'=>'Example','address'=>'Example street 1','city'=>'Example city','postal_code'=>'12345','country'=>'DE'];
        $builder=new AutomaticInvoiceSnapshot(json_encode(['seller'=>$party,'country'=>'DE','currency'=>'EUR','tax_basis_points'=>1900],JSON_THROW_ON_ERROR));
        $snapshot=$builder->build('12345678-1234-4234-8234-123456789abc',str_repeat('a',64),'EUR',[['name'=>'Product','cents'=>1190,'quantity'=>2]],2380,$party);
        self::assertSame(2000,$snapshot['lines'][0]['net_minor']);
        self::assertSame(2380,$snapshot['expected_gross_minor']);
    }
    public function testDisabledWithoutExplicitPolicy(): void
    {
        self::assertFalse((new AutomaticInvoiceSnapshot(''))->enabled());
    }
}
