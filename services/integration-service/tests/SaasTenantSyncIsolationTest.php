<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{EntitlementService,MembershipRepository,SubscriptionStore,TenantAccessGuard,TenantSyncReader,TenantSyncJobStore,TenantSyncMessage,TenantProductStagingStore,TenantSyncExecutionStore};
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasTenantSyncIsolationTest extends TestCase
{
    private const ORG='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
    private const DRAFT='8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10';
    private const JOB='bf135ac4-1e28-4bd0-9c20-5f430cbdc291';
    private const TOKEN='d11305df-4cc7-46e7-9e03-11b4310bc9fb';

    private function entitlements(Connection $db): EntitlementService
    {
        return new EntitlementService(new TenantAccessGuard(new MembershipRepository($db)),new SubscriptionStore($db));
    }

    private function db(bool $member=true,bool $draft=true,bool $pending=false,bool $diagnostic=false): Connection
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchOne')->willReturnCallback(static function(string $sql,array $params=[]) use ($member,$draft,$pending,$diagnostic) {
            if (str_contains($sql,'SELECT m.role')) return $member?'owner':false;
            if (str_contains($sql,'FROM saas_organizations')) return self::ORG;
            if (str_contains($sql,'FROM saas_connector_drafts')) return $draft?self::DRAFT:false;
            if (str_contains($sql,'COUNT(*)')) return 0;
            if (str_contains($sql,'FROM saas_sync_jobs')) return $pending?self::JOB:false;
            if (str_contains($sql,'FROM saas_connector_diagnostic_attempts')) return $diagnostic?self::JOB:false;
            throw new \LogicException('Unexpected test query');
        });
        $db->method('fetchAssociative')->willReturnCallback(static function(string $sql) use ($draft) {
            if (str_contains($sql,'SELECT s.plan')) return ['plan'=>'starter','status'=>'active','access_until'=>'2099-01-01 00:00:00'];
            if (str_contains($sql,'SELECT id,credential_version FROM saas_connector_drafts')) return $draft?['id'=>self::DRAFT,'credential_version'=>2]:false;
            return false;
        });
        return $db;
    }

    public function testForeignOrganizationCannotListJobs(): void
    {
        $db=$this->db(false);
        $db->expects(self::never())->method('fetchAllAssociative');
        $this->expectException(AccessDeniedException::class);
        (new TenantSyncReader($db,$this->entitlements($db)))->jobs(self::ORG,'issuer','foreign',self::DRAFT);
    }

    public function testForeignDraftCannotReadPresence(): void
    {
        $db=$this->db(true,false);
        $db->expects(self::never())->method('fetchAllAssociative');
        $this->expectException(AccessDeniedException::class);
        (new TenantSyncReader($db,$this->entitlements($db)))->presence(self::ORG,'issuer','owner',self::DRAFT);
    }

    public function testForeignJobCannotReadProducts(): void
    {
        $db=$this->db();
        $db->expects(self::never())->method('fetchAllAssociative');
        $this->expectException(AccessDeniedException::class);
        (new TenantSyncReader($db,$this->entitlements($db)))->products(self::ORG,'issuer','owner',self::DRAFT,self::JOB);
    }

    public function testJobListBindsTenantAndIdentity(): void
    {
        $db=$this->db();
        $db->expects(self::once())->method('fetchAllAssociative')->with(
            self::callback(static fn(string $sql):bool=>str_contains($sql,'j.organization_id=? AND j.draft_id=?')&&str_contains($sql,'m.issuer=? AND m.subject=?')&&!str_contains($sql,'execution_token')),
            [self::ORG,self::DRAFT,'issuer','owner']
        )->willReturn([]);
        self::assertSame([], (new TenantSyncReader($db,$this->entitlements($db)))->jobs(self::ORG,'issuer','owner',self::DRAFT));
    }

    public function testPendingJobBlocksNewReservation(): void
    {
        $db=$this->db(true,true,true);
        $db->method('isTransactionActive')->willReturn(true);
        $db->expects(self::never())->method('insert');
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('already pending');
        (new TenantSyncJobStore($db,$this->entitlements($db)))->reserveWithinTransaction(self::ORG,'issuer','owner',self::DRAFT,'full');
    }

    public function testActiveDiagnosticBlocksNewReservation(): void
    {
        $db=$this->db(true,true,false,true);
        $db->method('isTransactionActive')->willReturn(true);
        $db->expects(self::never())->method('insert');
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('diagnostic is already running');
        (new TenantSyncJobStore($db,$this->entitlements($db)))->reserveWithinTransaction(self::ORG,'issuer','owner',self::DRAFT,'full');
    }

    public function testInvalidMessageScopeIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TenantSyncMessage(self::ORG,self::DRAFT,'invalid');
    }

    public function testMessageCarriesOnlyScope(): void
    {
        $message=new TenantSyncMessage(self::ORG,self::DRAFT,self::JOB);
        self::assertSame(['organizationId'=>self::ORG,'draftId'=>self::DRAFT,'jobId'=>self::JOB],get_object_vars($message));
    }

    public function testStaleExecutionCannotStageProducts(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(false);
        $db->method('transactional')->willReturnCallback(static fn(callable $fn)=>$fn());
        $db->method('fetchOne')->willReturn(self::ORG);
        $db->expects(self::once())->method('fetchAssociative')->with(
            self::callback(static fn(string $sql):bool=>str_contains($sql,'j.execution_token=?')&&str_contains($sql,'j.lease_until>UTC_TIMESTAMP()')&&str_contains($sql,'d.credential_version=j.credential_version')),
            [self::ORG,self::DRAFT,self::JOB,self::TOKEN]
        )->willReturn(false);
        $db->expects(self::never())->method('executeStatement');
        $this->expectException(\DomainException::class);
        (new TenantProductStagingStore($db,$this->entitlements($db)))->stage(new TenantSyncMessage(self::ORG,self::DRAFT,self::JOB),[['external_id'=>'sku','payload'=>['name'=>'Product']]],self::TOKEN);
    }

    public function testDuplicateDeliveryCannotClaimNonQueuedJob(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(false);
        $db->method('transactional')->willReturnCallback(static fn(callable $fn)=>$fn());
        $db->method('fetchOne')->willReturn(self::ORG);
        $db->expects(self::once())->method('fetchAssociative')->with(
            self::callback(static fn(string $sql):bool=>str_contains($sql,"j.status='queued'")&&str_contains($sql,'FOR UPDATE')),
            [self::ORG,self::DRAFT,self::JOB]
        )->willReturn(false);
        $db->expects(self::never())->method('executeStatement');
        self::assertNull((new TenantSyncExecutionStore($db,$this->entitlements($db)))->claim(new TenantSyncMessage(self::ORG,self::DRAFT,self::JOB)));
    }
}
