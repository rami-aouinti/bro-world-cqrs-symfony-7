<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Application\SyncPolicyStore;
use PHPUnit\Framework\TestCase;
final class SyncPolicyStoreTest extends TestCase
{
    public function testValidPolicy():void
    {
        $policy=array_fill_keys(SyncPolicyStore::FIELDS,'manual');
        self::assertSame($policy,SyncPolicyStore::validate($policy));
    }
    public function testUnknownOwnerRejected():void
    {
        $policy=array_fill_keys(SyncPolicyStore::FIELDS,'manual');
        $policy['price']='unknown';
        $this->expectException(\InvalidArgumentException::class);
        SyncPolicyStore::validate($policy);
    }
}
