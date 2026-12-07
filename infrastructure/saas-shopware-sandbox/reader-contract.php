<?php
declare(strict_types=1);

// Standalone contract harness. Never loaded by Symfony or production DI.
require '/app/vendor/autoload.php';
require __DIR__.'/demo-fixtures.php';

use App\Integration\Infrastructure\Connector\ShopwareProductReader;
use App\Integration\Infrastructure\Security\{EndpointPolicy,CredentialVault};
use App\Integration\Application\Saas\TenantConnectorDraftInput;

if (getenv('SAAS_SANDBOX_CONTRACT_TEST') !== '1') {
    throw new RuntimeException('Explicit test mode required.');
}
$secret = getenv('SAAS_SANDBOX_SECRET');
if (!is_string($secret) || strlen($secret) < 32) {
    throw new RuntimeException('Dedicated sandbox secret required.');
}
$endpoint = EndpointPolicy::SANDBOX;
// Only the standalone test network defines this DNS alias.
$policy = new EndpointPolicy('', hash_hmac('sha256','endpoint-policy',$secret));
$reader = new ShopwareProductReader($policy);
function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
$vault = new CredentialVault(hash_hmac('sha256','fixture-vault',$secret));
$fixtures = demoFixtures($secret,$vault);
$a = $fixtures['tenant-a']['draft'];
$b = $fixtures['tenant-b']['draft'];
try {
    $vault->decrypt($a['credentials_ciphertext'],TenantConnectorDraftInput::context($b['organization_id'],$b['id'],$b['connector'],$b['endpoint']));
    throw new LogicException('Cross-tenant ciphertext accepted');
} catch (RuntimeException $expected) {
    check($expected->getMessage()==='Credential authentication failed','Unexpected vault error');
}
$catalogs = [];
foreach (['tenant-a','tenant-b'] as $tenant) {
    $draft = $fixtures[$tenant]['draft'];
    $credentials = $vault->decrypt($draft['credentials_ciphertext'],TenantConnectorDraftInput::context($draft['organization_id'],$draft['id'],$draft['connector'],$draft['endpoint']));
    $ids = [];
    for ($page=1;$page<=6;++$page) {
        $rows = $reader->products($endpoint,$credentials,$page,50);
        check(count($rows)===($page===6?0:50),'Unexpected page size');
        foreach ($rows as $row) {
            check(str_starts_with($row['productNumber'],strtoupper($tenant).'-'),'Tenant leak');
            $ids[]=$row['id'];
        }
    }
    check(count(array_unique($ids))===250,'Duplicate product identifier');
    $catalogs[$tenant]=$ids;
    $empty=$reader->products($endpoint,$credentials,1,50,['from'=>'2000-01-01T00:00:00+00:00','until'=>'2001-01-01T00:00:00+00:00']);
    check($empty===[],'Unexpected historical product');
}
check(array_intersect($catalogs['tenant-a'],$catalogs['tenant-b'])===[],'Cross-tenant product overlap');
foreach (['http://127.0.0.1:8080','http://shopware-sandbox:8080','http://integration-sandbox-service:8080/other','https://example.com'] as $invalid) {
    try {
        $policy->normalize($invalid);
        throw new RuntimeException('Unexpected endpoint permitted');
    } catch (InvalidArgumentException) {
        // Expected.
    }
}
try {
    (new EndpointPolicy(''))->normalize($endpoint);
    throw new RuntimeException('Production policy accepted sandbox');
} catch (InvalidArgumentException) {
    // Expected.
}
echo "Shopware reader contracts passed: 500 products, pagination, tenant isolation, incremental window, endpoint rejection.\n";
