<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;

final readonly class TenantProductStagingStore
{
    public function __construct(private Connection $db, private EntitlementService $entitlements) {}

    /** @param list<array{external_id:string,payload:array}> $products */
    public function stage(TenantSyncMessage $message, array $products, string $token): void
    {
        if (count($products) > 100) {
            throw new \InvalidArgumentException('Staging batch exceeds limit.');
        }
        if ($this->db->isTransactionActive()) {
            throw new \LogicException('Staging requires its own transaction.');
        }
        $this->db->transactional(function () use ($message, $products, $token): void {
            $org = $this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status='active' FOR UPDATE", [$message->organizationId]);
            if (!is_string($org)) {
                throw new \DomainException('Synchronization unavailable.');
            }
            $job = $this->db->fetchAssociative("SELECT j.actor_issuer,j.actor_subject FROM saas_sync_jobs j JOIN saas_connector_drafts d ON d.organization_id=j.organization_id AND d.id=j.draft_id AND d.credential_version=j.credential_version WHERE j.organization_id=? AND j.draft_id=? AND j.id=? AND j.status='running' AND j.execution_token=? AND j.lease_until>UTC_TIMESTAMP() AND d.deleted_at IS NULL FOR UPDATE", [$org,$message->draftId,$message->jobId,$token]);
            if (!$job) {
                throw new \DomainException('Synchronization unavailable.');
            }
            $this->entitlements->requireConnectionPlan($org,$job['actor_issuer'],$job['actor_subject'],new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
            foreach ($products as $product) {
                $id = $product['external_id'];
                if (!is_string($id) || $id === '' || strlen($id) > 191 || !is_array($product['payload'])) {
                    throw new \InvalidArgumentException('Invalid staged product.');
                }
                $normalized = TenantProductFingerprint::normalize($product['payload']);
                $fingerprint = TenantProductFingerprint::hash($normalized);
                $payload = json_encode($normalized, JSON_THROW_ON_ERROR);
                if (strlen($payload) > 262144) {
                    throw new \InvalidArgumentException('Staged product exceeds size limit.');
                }
                $this->db->executeStatement('INSERT INTO saas_sync_staged_products (organization_id,draft_id,job_id,external_id,payload,fingerprint,updated_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE payload=?,fingerprint=?,updated_at=UTC_TIMESTAMP()', [$org,$message->draftId,$message->jobId,$id,$payload,$fingerprint,$payload,$fingerprint]);
            }
            $this->db->executeStatement('UPDATE saas_sync_jobs SET processed_count=(SELECT COUNT(*) FROM saas_sync_staged_products WHERE organization_id=? AND draft_id=? AND job_id=?) WHERE organization_id=? AND draft_id=? AND id=?', [$org,$message->draftId,$message->jobId,$org,$message->draftId,$message->jobId]);
        });
    }
}
