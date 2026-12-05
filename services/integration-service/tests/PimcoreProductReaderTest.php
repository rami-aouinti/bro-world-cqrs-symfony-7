<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Infrastructure\Connector\PimcoreProductReader;
use PHPUnit\Framework\TestCase;
final class PimcoreProductReaderTest extends TestCase
{
    public function testNormalize(): void
    {
        $rows=PimcoreProductReader::normalize(['data'=>['getProductListing'=>['edges'=>[['node'=>['id'=>'42','sku'=>'P42','name'=>'Product']]]]]],25);
        self::assertSame('P42',$rows[0]['productNumber']);
        self::assertSame('Product',$rows[0]['name']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/',$rows[0]['id']);
    }
    public function testGraphqlErrorsRejected(): void
    {
        $this->expectException(\RuntimeException::class);
        PimcoreProductReader::normalize(['errors'=>[['message'=>'denied']]],25);
    }
    public function testInvalidConfigurationRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PimcoreProductReader::validateCredentials(['configuration'=>'../bad','api_key'=>'secret']);
    }
    public function testEmptyPage(): void
    {
        self::assertSame([],PimcoreProductReader::normalize(['data'=>['getProductListing'=>['edges'=>[]]]],25));
    }
}
