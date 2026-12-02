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
    public function testAllSupportedCurrenciesRetainOriginalGross(): void
    {
        $party=['name'=>'Example','address'=>'Example street 1','city'=>'Example city','postal_code'=>'12345','country'=>'DE'];
        $builder=new AutomaticInvoiceSnapshot(json_encode(['seller'=>$party,'country'=>'DE','currency'=>'EUR','tax_basis_points'=>1900],JSON_THROW_ON_ERROR));
        foreach (['EUR','USD','GBP'] as $currency) {
            $snapshot=$builder->build('12345678-1234-4234-8234-123456789abc',str_repeat('a',64),$currency,[['name'=>'Product','cents'=>1999,'quantity'=>1]],1999,$party);
            self::assertSame($currency,$snapshot['currency']);
            self::assertSame(1999,$snapshot['expected_gross_minor']);
            self::assertSame(1680,$snapshot['lines'][0]['net_minor']);
        }
    }

    public function testUnsupportedCurrencyIsRejected(): void
    {
        $party=['name'=>'Example','address'=>'Example street 1','city'=>'Example city','postal_code'=>'12345','country'=>'DE'];
        $builder=new AutomaticInvoiceSnapshot(json_encode(['seller'=>$party,'country'=>'DE','tax_basis_points'=>1900],JSON_THROW_ON_ERROR));
        $this->expectException(\InvalidArgumentException::class);
        $builder->build('12345678-1234-4234-8234-123456789abc',str_repeat('a',64),'JPY',[['name'=>'Product','cents'=>1999,'quantity'=>1]],1999,$party);
    }

    public function testDisabledWithoutExplicitPolicy(): void
    {
        self::assertFalse((new AutomaticInvoiceSnapshot(''))->enabled());
    }
}
