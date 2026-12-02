<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Payment\Provider\PayPalSandbox;
use PHPUnit\Framework\TestCase;
final class PayPalManualAuthorizationTest extends TestCase
{
    private function order():array {return ['intent'=>'AUTHORIZE','purchase_units'=>[['custom_id'=>'binding','amount'=>['currency_code'=>'EUR','value'=>'10.00']]]];}
    public function testOwnedOrder():void {self::assertSame('binding',PayPalSandbox::assertOrder($this->order(),'binding')['custom_id']);}
    public function testRejectsWrongBinding():void {$this->expectException(\DomainException::class);PayPalSandbox::assertOrder($this->order(),'other');}
    public function testRejectsWrongAmount():void {$this->expectException(\DomainException::class);PayPalSandbox::assertAmount(['amount'=>['currency_code'=>'EUR','value'=>'9.99']]);}
}
