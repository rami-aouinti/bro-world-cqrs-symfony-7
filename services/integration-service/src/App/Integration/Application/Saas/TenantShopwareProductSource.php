<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use App\Integration\Infrastructure\Connector\ShopwareProductReader;
use App\Integration\Infrastructure\Security\CredentialVault;
use App\Integration\Infrastructure\Security\EndpointPolicy;
use Doctrine\DBAL\Connection;

final readonly class TenantShopwareProductSource implements TenantSyncProductSource
{
    public function __construct(
        private Connection $db,
        private EntitlementService $entitlements,
        private CredentialVault $tenantVault,
        private EndpointPolicy $tenantPolicy,
    ) {}

    public function batches(TenantSyncMessage $message, string $token): iterable
    {
        $reader = new ShopwareProductReader($this->tenantPolicy);
        // Fail closed on the pilot limit rather than report a truncated snapshot as complete.
        for ($page = 1; $page <= 101; ++$page) {
            $row = $this->db->fetchAssociative("SELECT j.actor_issuer,j.actor_subject,j.mode,j.window_from,j.window_until,d.id,d.organization_id,d.connector,d.endpoint,d.credentials_ciphertext FROM saas_sync_jobs j JOIN saas_connector_drafts d ON d.organization_id=j.organization_id AND d.id=j.draft_id AND d.credential_version=j.credential_version JOIN saas_organizations o ON o.id=j.organization_id AND o.status='active' WHERE j.organization_id=? AND j.draft_id=? AND j.id=? AND j.status='running' AND j.execution_token=? AND j.lease_until>UTC_TIMESTAMP() AND j.mode IN ('full','incremental') AND d.connector='shopware' AND d.deleted_at IS NULL", [$message->organizationId,$message->draftId,$message->jobId,$token]);
            if (!$row) {
                throw new \DomainException('Synchronization unavailable.');
            }
            $this->entitlements->requireConnectionPlan($row['organization_id'],$row['actor_issuer'],$row['actor_subject'],new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
            $endpoint = $this->tenantPolicy->normalize($row['endpoint']);
            if (!str_starts_with($endpoint, 'https://') || $this->tenantPolicy->isSandbox($endpoint)) {
                throw new \DomainException('Invalid tenant endpoint.');
            }
            $window = null;
            if ($row['mode'] === 'incremental') {
                if (!is_string($row['window_from']) || !is_string($row['window_until']) || $row['window_from'] >= $row['window_until']) {
                    throw new \DomainException('Invalid incremental window.');
                }
                $utc = new \DateTimeZone('UTC');
                $window = [
                    'from'=>(new \DateTimeImmutable($row['window_from'],$utc))->format('Y-m-d\TH:i:s.vP'),
                    'until'=>(new \DateTimeImmutable($row['window_until'],$utc))->format('Y-m-d\TH:i:s.vP'),
                ];
            }
            $credentials = $this->tenantVault->decrypt($row['credentials_ciphertext'],TenantConnectorDraftInput::context($row['organization_id'],$row['id'],$row['connector'],$row['endpoint']));
            try {
                $products = $reader->products($endpoint,$credentials,$page,50,$window);
            } finally {
                unset($credentials);
            }
            if ($page === 101 && $products !== []) {
                throw new \DomainException('Pilot synchronization product limit exceeded.');
            }
            $batch = [];
            foreach ($products as $product) {
                if (!is_array($product) || !is_string($product['id'] ?? null) || !preg_match('/^[a-f0-9]{32}$/iD',$product['id'])) {
                    throw new \DomainException('Invalid Shopware product identifier.');
                }
                $payload = $product['attributes'] ?? $product;
                if (!is_array($payload)) {
                    throw new \DomainException('Invalid Shopware product.');
                }
                $batch[] = ['external_id'=>strtolower($product['id']),'payload'=>array_intersect_key($payload,array_flip(['productNumber','name','stock','active','updatedAt','createdAt']))];
            }
            if ($batch !== []) {
                yield $batch;
            }
            if (count($products) < 50) {
                return;
            }
        }
    }
}
