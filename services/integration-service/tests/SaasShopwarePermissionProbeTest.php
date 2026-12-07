<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Infrastructure\Connector\ShopwareReadPermissionProbe;
use PHPUnit\Framework\TestCase;

final class SaasShopwarePermissionProbeTest extends TestCase
{
    public function testEmptyCatalogIsValidReadPermission(): void
    {
        self::assertSame('product_read_allowed',ShopwareReadPermissionProbe::classifyProductResponse(200,['data'=>[]]));
    }

    public function testOneProductIdIsAccepted(): void
    {
        self::assertSame('product_read_allowed',ShopwareReadPermissionProbe::classifyProductResponse(200,['data'=>[['id'=>str_repeat('a',32)]]]));
    }

    public function testUnauthorizedAndForbiddenAreSeparatedFromTransportErrors(): void
    {
        foreach ([401,403] as $status) {
            self::assertSame('product_access_denied',ShopwareReadPermissionProbe::classifyProductResponse($status,[]));
        }
        foreach ([0,429,500] as $status) {
            self::assertSame('unavailable',ShopwareReadPermissionProbe::classifyProductResponse($status,[]));
        }
    }

    public function testMalformedOrOversizedResultIsNotAccepted(): void
    {
        foreach ([[],['data'=>null],['data'=>[['id'=>'invalid']]],['data'=>[['id'=>str_repeat('a',32)],['id'=>str_repeat('b',32)]]]] as $body) {
            self::assertSame('unavailable',ShopwareReadPermissionProbe::classifyProductResponse(200,$body));
        }
    }
}
