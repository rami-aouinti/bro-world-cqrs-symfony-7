<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Application\SnapshotComparison;
use PHPUnit\Framework\TestCase;
final class SnapshotComparisonTest extends TestCase
{
    public function testClassification():void
    {
        $p=['sku'=>'ABC','name'=>'Product','stock'=>2,'active'=>true];
        self::assertSame('added',SnapshotComparison::classify(null,$p));
        self::assertSame('missing',SnapshotComparison::classify($p,null));
        self::assertSame('unchanged',SnapshotComparison::classify($p,$p+['updated_at'=>'2026-12-05']));
        self::assertSame('changed',SnapshotComparison::classify($p,array_replace($p,['stock'=>3])));
    }
}
