<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{ConnectorDiagnosticLimitExceeded,EntitlementService,MembershipRepository,SubscriptionStore,TenantAccessGuard,TenantConnectorDiagnosticAttempts};
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasConnectorDiagnosticAttemptsTest extends TestCase
{
    private const ORG='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
    private const DRAFT='8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10';

    private function service(Connection $db): TenantConnectorDiagnosticAttempts
    {
        return new TenantConnectorDiagnosticAttempts($db,new EntitlementService(new TenantAccessGuard(new MembershipRepository($db)),new SubscriptionStore($db)));
    }

    private function db(int $hour,int $recent,bool $owned=true,bool $syncPending=false): Connection
    {
        $db=$this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(false);
        $db->method('transactional')->willReturnCallback(static fn(callable $fn)=>$fn());
        $db->method('fetchAssociative')->willReturn(['plan'=>'starter','status'=>'active','access_until'=>'2099-01-01 00:00:00']);
        $db->method('fetchOne')->willReturnCallback(static function(string $sql) use ($hour,$recent,$owned,$syncPending) {
            if (str_contains($sql,'FROM saas_connector_drafts')) return $owned?self::DRAFT:false;
            if (str_contains($sql,'COUNT(*)')) return str_contains($sql,'draft_id=?')?$recent:$hour;
            if (str_contains($sql,"status='started'")) return false;
            if (str_contains($sql,'FROM saas_sync_jobs')) return $syncPending?self::DRAFT:false;
            if (str_contains($sql,'FOR UPDATE')) return self::ORG;
            return 'owner';
        });
        return $db;
    }

    public function testHourlyLimitBlocksReservation(): void
    {
        $db=$this->db(10,0);
        $db->expects(self::never())->method('insert');
        $this->expectException(ConnectorDiagnosticLimitExceeded::class);
        $this->service($db)->reserve(self::ORG,'issuer','owner',self::DRAFT);
    }

    public function testDraftCooldownBlocksReservation(): void
    {
        $db=$this->db(1,1);
        $db->expects(self::never())->method('insert');
        $this->expectException(ConnectorDiagnosticLimitExceeded::class);
        $this->service($db)->reserve(self::ORG,'issuer','owner',self::DRAFT);
    }

    public function testForeignDraftIsDenied(): void
    {
        $db=$this->db(0,0,false);
        $db->expects(self::never())->method('insert');
        $this->expectException(AccessDeniedException::class);
        $this->service($db)->reserve(self::ORG,'issuer','owner',self::DRAFT);
    }

    public function testPendingSyncBlocksReservation(): void
    {
        $db=$this->db(0,0,true,true);
        $db->expects(self::never())->method('insert');
        $this->expectException(ConnectorDiagnosticLimitExceeded::class);
        $this->expectExceptionMessage('Synchronization already pending.');
        $this->service($db)->reserve(self::ORG,'issuer','owner',self::DRAFT);
    }

    public function testReservationPersistsOnlySafeFields(): void
    {
        $db=$this->db(0,0);
        $db->expects(self::once())->method('insert')->with('saas_connector_diagnostic_attempts',self::callback(static fn(array $row):bool=>array_keys($row)===['id','organization_id','draft_id','status','started_at']&&$row['status']==='started'&&$row['organization_id']===self::ORG&&$row['draft_id']===self::DRAFT))->willReturn(1);
        self::assertTrue(\Ramsey\Uuid\Uuid::isValid($this->service($db)->reserve(self::ORG,'issuer','owner',self::DRAFT)));
    }
}
