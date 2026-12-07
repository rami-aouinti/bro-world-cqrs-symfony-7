<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantSyncJobStore
{
    public function __construct(private Connection $db, private EntitlementService $entitlements) {}

    public function enqueue(string $org, string $issuer, string $subject, string $draft, string $mode): string
    {
        TenantContext::validateIdentity($issuer, $subject);
        if (!Uuid::isValid($org) || !Uuid::isValid($draft)) {
            throw new AccessDeniedException('Connector unavailable.');
        }
        // Only the internal store supports incremental reservation until the API is enabled.
        if (!in_array($mode, ['full','incremental'], true)) {
            throw new \InvalidArgumentException('Unsupported synchronization mode.');
        }
        if ($this->db->isTransactionActive()) {
            throw new \LogicException('Job reservation requires its own transaction.');
        }
        return $this->db->transactional(fn (): string => $this->reserveWithinTransaction($org,$issuer,$subject,$draft,$mode));
    }

    /** Internal entry point for the scheduler; caller owns the transaction. */
    public function reserveWithinTransaction(string $org,string $issuer,string $subject,string $draft,string $mode): string
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)||!Uuid::isValid($draft)) throw new AccessDeniedException('Connector unavailable.');
        if (!in_array($mode,['full','incremental'],true)) throw new \InvalidArgumentException('Unsupported synchronization mode.');
        if (!$this->db->isTransactionActive()) throw new \LogicException('An active transaction is required.');
            $locked = $this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status='active' FOR UPDATE", [$org]);
            if (!is_string($locked)) {
                throw new AccessDeniedException('Connector unavailable.');
            }
            $this->entitlements->requireConnectionPlan($locked, $issuer, $subject, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
            $row = $this->db->fetchAssociative("SELECT id,credential_version FROM saas_connector_drafts WHERE organization_id=? AND id=? AND connector='shopware' AND deleted_at IS NULL FOR UPDATE", [$locked, $draft]);
            if (!$row) {
                throw new AccessDeniedException('Connector unavailable.');
            }
            if ($this->db->fetchOne("SELECT id FROM saas_sync_jobs WHERE organization_id=? AND draft_id=? AND status IN ('queued','running') LIMIT 1 FOR UPDATE", [$locked, $row['id']])) {
                throw new \DomainException('A synchronization is already pending.');
            }
            // The organization lock serializes admission across all its connectors.
            $hourly = (int) $this->db->fetchOne('SELECT COUNT(*) FROM saas_sync_jobs WHERE organization_id=? AND created_at>=UTC_TIMESTAMP()-INTERVAL 1 HOUR', [$locked]);
            $pending = (int) $this->db->fetchOne("SELECT COUNT(*) FROM saas_sync_jobs WHERE organization_id=? AND status IN ('queued','running')", [$locked]);
            $recent = (int) $this->db->fetchOne('SELECT COUNT(*) FROM saas_sync_jobs WHERE organization_id=? AND draft_id=? AND created_at>=UTC_TIMESTAMP()-INTERVAL 60 SECOND', [$locked,$row['id']]);
            if ($hourly >= 10 || $pending >= 2 || $recent > 0) {
                throw new \DomainException('Synchronization admission limit reached.');
            }
            if ($this->db->fetchOne("SELECT id FROM saas_connector_diagnostic_attempts WHERE organization_id=? AND draft_id=? AND status='started' LIMIT 1 FOR UPDATE", [$locked,$row['id']])) {
                throw new \DomainException('A diagnostic is already running.');
            }
            $until = gmdate('Y-m-d H:i:s');
            $from = null;
            if ($mode === 'incremental') {
                $cursor = $this->db->fetchOne('SELECT watermark FROM saas_sync_cursors WHERE organization_id=? AND draft_id=? AND credential_version=? FOR UPDATE', [$locked,$row['id'],(int)$row['credential_version']]);
                if (!is_string($cursor) || $cursor >= $until) {
                    throw new \DomainException('A completed full synchronization and a valid cursor are required.');
                }
                // Overlap protects against small clock differences and delayed writes.
                $from = (new \DateTimeImmutable($cursor,new \DateTimeZone('UTC')))->modify('-5 minutes')->format('Y-m-d H:i:s');
            }
            $id = Uuid::uuid4()->toString();
            $this->db->insert('saas_sync_jobs', [
                'id' => $id,
                'organization_id' => $locked,
                'draft_id' => $row['id'],
                'credential_version' => (int) $row['credential_version'],
                'actor_issuer' => $issuer,
                'actor_subject' => $subject,
                'mode' => $mode,
                'window_from' => $from,
                'window_until' => $until,
                'status' => 'queued',
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            return $id;
    }
}
