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
    public function testCustomSchema(): void
    {
        $credentials=['schema'=>'{"listing":"getArticleListing","sku":"articleNumber","stock":"quantity","images":"imageUrls"}'];
        $query=PimcoreProductReader::query($credentials,2,25);
        self::assertStringContainsString('getArticleListing(first: 25, after: 25',$query);
        self::assertStringContainsString('sku: articleNumber',$query);
        self::assertStringContainsString('images: imageUrls',$query);
        $rows=PimcoreProductReader::normalize(['data'=>['getArticleListing'=>['edges'=>[['node'=>['id'=>42,'sku'=>'SKU42','name'=>'Article','stock'=>4,'images'=>['/a.jpg']]]]]]],25,'getArticleListing');
        self::assertSame(4,$rows[0]['stock']);
        self::assertSame(['/a.jpg'],$rows[0]['pimcore_metadata']['images']);
    }
    public function testSchemaRejectsGraphqlInjection(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PimcoreProductReader::schema(['schema'=>'{"sku":"id } mutation {"}']);
    }
    public function testDeltaQuery(): void
    {
        $query=PimcoreProductReader::query([],1,25,['from'=>'2026-01-01T00:00:00Z','until'=>'2026-01-02T00:00:00Z']);
        self::assertStringContainsString('modificationDate',$query);
        self::assertStringContainsString('$gte',$query);
        self::assertStringContainsString('$lt',$query);
        self::assertStringContainsString('1767225600',$query);
    }
    public function testEmptyPage(): void
    {
        self::assertSame([],PimcoreProductReader::normalize(['data'=>['getProductListing'=>['edges'=>[]]]],25));
    }
}
