<?php
declare(strict_types=1);

require '/app/vendor/autoload.php';
require __DIR__.'/demo-fixtures.php';

use App\Integration\Application\Saas\{EntitlementService,MembershipRepository,SubscriptionStore,TenantAccessGuard,TenantSyncJobStore,TenantSyncExecutionStore,TenantSyncRunner,TenantSyncProductSource,TenantProductStagingStore,TenantSyncMessage,TenantSyncReader,TenantSyncRecovery,TenantConnectorDraftInput};
use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};
use App\Integration\Infrastructure\Connector\ShopwareProductReader;
use Doctrine\DBAL\DriverManager;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

function check(bool $ok,string $label): void { if (!$ok) throw new RuntimeException($label); }
if (getenv('SAAS_SANDBOX_CONTRACT_TEST')!=='1') throw new RuntimeException('Test mode required');
$secret=getenv('SAAS_SANDBOX_SECRET');
if (!is_string($secret)||strlen($secret)<32) throw new RuntimeException('Test secret required');
$db=DriverManager::getConnection(['driver'=>'pdo_mysql','host'=>'sync-test-db','port'=>3306,'dbname'=>'saas_sync_contract','user'=>'contract','password'=>getenv('SAAS_SYNC_TEST_DB_PASSWORD') ?: 'unused-test-only','charset'=>'utf8mb4']);
// Fail closed: only a fresh disposable schema is supported.
check($db->fetchOne('SELECT DATABASE()')==='saas_sync_contract','Unexpected database');
check((int)$db->fetchOne('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()')===0,'Test schema must be empty');
$namespace='App\\Shared\\Infrastructure\\Persistence\\Doctrine\\Migrations\\';
$versions=['20261207010000','20261207020000','20261207100000','20261207110000','20261207120000','20261207130000','20261207140000','20261207141000','20261207142000','20261207143000','20261207144000','20261207145000','20261207146000','20261207147000','20261207148000','20261207149000','20261207150000','20261207151000'];
foreach ($versions as $version) {
    require_once '/app/migrations/Version'.$version.'.php';
    $class=$namespace.'Version'.$version;
    $migration=new $class($db,new \Psr\Log\NullLogger());
    $migration->up(new \Doctrine\DBAL\Schema\Schema());
    foreach ($migration->getSql() as $query) $db->executeStatement($query->getStatement(),$query->getParameters(),$query->getTypes());
}
$vault=new CredentialVault(hash_hmac('sha256','fixture-vault',$secret));
$fixtures=demoFixtures($secret,$vault);
$issuer='urn:bro-world:saas:sandbox';
foreach ($fixtures as $tenant=>$fixture) {
    $org=$fixture['draft']['organization_id'];
    $now=gmdate('Y-m-d H:i:s');
    $db->insert('saas_organizations',['id'=>$org,'name'=>'Demo '.$tenant,'slug'=>$tenant,'status'=>'active','created_at'=>$now]);
    $db->insert('saas_memberships',['organization_id'=>$org,'issuer'=>$issuer,'subject'=>$tenant,'role'=>'owner','created_at'=>$now,'member_id'=>\Ramsey\Uuid\Uuid::uuid4()->toString()]);
    $db->insert('saas_subscriptions',['organization_id'=>$org,...$fixture['subscription'],'updated_at'=>$now]);
    $db->insert('saas_connector_drafts',[...$fixture['draft'],'created_at'=>$now]);
}
$ent=new EntitlementService(new TenantAccessGuard(new MembershipRepository($db)),new SubscriptionStore($db));
$jobs=new TenantSyncJobStore($db,$ent);
$execution=new TenantSyncExecutionStore($db,$ent);
$staging=new TenantProductStagingStore($db,$ent);
$reader=new TenantSyncReader($db,$ent);
$policy=new EndpointPolicy('',hash_hmac('sha256','endpoint-policy',$secret));
$shopware=new ShopwareProductReader($policy);
// Test-only source adapter: production TenantShopwareProductSource remains HTTPS-only.
$source=new class($db,$vault,$shopware) implements TenantSyncProductSource {
    public function __construct(private $db,private $vault,private $reader) {}
    public function batches(TenantSyncMessage $message,string $token): iterable {
        $row=$this->db->fetchAssociative('SELECT j.mode,j.window_from,j.window_until,d.* FROM saas_sync_jobs j JOIN saas_connector_drafts d ON d.organization_id=j.organization_id AND d.id=j.draft_id WHERE j.organization_id=? AND j.draft_id=? AND j.id=? AND j.execution_token=?',[$message->organizationId,$message->draftId,$message->jobId,$token]);
        if (!$row) throw new RuntimeException('Invalid scope');
        $credentials=$this->vault->decrypt($row['credentials_ciphertext'],TenantConnectorDraftInput::context($row['organization_id'],$row['id'],$row['connector'],$row['endpoint']));
        $window=$row['mode']==='incremental'?['from'=>str_replace(' ','T',$row['window_from']).'Z','until'=>str_replace(' ','T',$row['window_until']).'Z']:null;
        for($page=1;$page<=6;$page++){
            $rows=$this->reader->products($row['endpoint'],$credentials,$page,50,$window);
            if ($rows) yield array_map(static fn($r)=>['external_id'=>$r['id'],'payload'=>array_intersect_key($r,array_flip(['productNumber','name','stock','active','updatedAt','createdAt']))],$rows);
            if(count($rows)<50) return;
        }
    }
};
$runner=new TenantSyncRunner($execution,$source,$staging);
function reserve($jobs,$db,$fixtures,$tenant,$mode='full'): TenantSyncMessage {
    $d=$fixtures[$tenant]['draft'];
    // Advance only fixture admission timestamps, never production data.
    $db->executeStatement('UPDATE saas_sync_jobs SET created_at=UTC_TIMESTAMP()-INTERVAL 61 SECOND WHERE organization_id=?',[$d['organization_id']]);
    return new TenantSyncMessage($d['organization_id'],$d['id'],$jobs->enqueue($d['organization_id'],'urn:bro-world:saas:sandbox',$tenant,$d['id'],$mode));
}
function detail($db,TenantSyncMessage $m): array {return $db->fetchAssociative('SELECT * FROM saas_sync_jobs WHERE organization_id=? AND draft_id=? AND id=?',[$m->organizationId,$m->draftId,$m->jobId]);}
function control(string $secret,array $payload): void {
    $c=curl_init('http://integration-sandbox-service:8080/sandbox/control');
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$secret],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'']);
    try {curl_exec($c);check(curl_getinfo($c,CURLINFO_RESPONSE_CODE)===200,'Fixture mutation failed');}finally{curl_close($c);}
}
// Real Symfony AMQP transport, isolated broker and queue.
$transport=(new \Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpTransportFactory())->createTransport(
    'amqp://contract:contract-only@sync-test-broker:5672/%2f/saas_contract',
    ['exchange'=>['name'=>'saas_contract','type'=>'direct','default_publish_routing_key'=>'sync'],'queues'=>['saas_contract'=>['binding_keys'=>['sync']]],'auto_setup'=>true],
    new \Symfony\Component\Messenger\Transport\Serialization\PhpSerializer()
);
$transport->setup();
function deliver($transport,$runner,TenantSyncMessage $message,bool $duplicate=false): void {
    $transport->send(new \Symfony\Component\Messenger\Envelope($message));
    $received=null;
    for($i=0;$i<30;$i++){
        foreach($transport->get() as $envelope){$received=$envelope;break;}
        if($received)break;
        usleep(100000);
    }
    check($received!==null,'AMQP delivery missing');
    $m=$received->getMessage();
    check($m instanceof TenantSyncMessage&&$m->organizationId===$message->organizationId&&$m->draftId===$message->draftId&&$m->jobId===$message->jobId,'AMQP scope mismatch');
    $runner->run($m);
    $transport->ack($received);
}
$a=reserve($jobs,$db,$fixtures,'tenant-a');
$b=reserve($jobs,$db,$fixtures,'tenant-b');
foreach ([$a,$b] as $m) {
    deliver($transport,$runner,$m);
    $r=detail($db,$m);
    check($r['status']==='completed'&&(int)$r['added_count']===250,'Full sync failed');
    deliver($transport,$runner,$m);
    check((int)detail($db,$m)['attempt_count']===1,'Duplicate delivery executed');
}
check((int)$db->fetchOne('SELECT COUNT(*) FROM saas_sync_product_registry')===500,'Registry count mismatch');
try {$reader->detail($a->organizationId,$issuer,'tenant-a',$a->draftId,$b->jobId);throw new LogicException('Foreign job disclosed');}catch(AccessDeniedException){}
$id=md5('tenant-a:1');
control($secret,['tenant'=>'tenant-a','action'=>'product','id'=>$id,'stock'=>777,'visible'=>true]);
// Select a deterministic incremental window including the mutation, even when jobs run in one second.
$db->executeStatement('UPDATE saas_sync_cursors SET watermark=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE organization_id=?',[$a->organizationId]);
$i=reserve($jobs,$db,$fixtures,'tenant-a','incremental');
$db->executeStatement('UPDATE saas_sync_jobs SET window_until=UTC_TIMESTAMP()+INTERVAL 2 SECOND WHERE id=?',[$i->jobId]);
$runner->run($i);
check(detail($db,$i)['status']==='completed'&&(int)detail($db,$i)['changed_count']===1,'Incremental change failed');
control($secret,['tenant'=>'tenant-a','action'=>'product','id'=>$id,'stock'=>777,'visible'=>false]);
$m=reserve($jobs,$db,$fixtures,'tenant-a');
$runner->run($m);
check((int)detail($db,$m)['newly_missing_count']===1,'Missing detection failed');
control($secret,['tenant'=>'tenant-a','action'=>'product','id'=>$id,'stock'=>777,'visible'=>true]);
$m=reserve($jobs,$db,$fixtures,'tenant-a');
$runner->run($m);
check((int)detail($db,$m)['reappeared_count']===1,'Reappearance detection failed');
$m=reserve($jobs,$db,$fixtures,'tenant-a');
$token=$execution->claim($m);
check(is_string($token)&&$execution->claim($m)===null,'Exclusive claim failed');
$db->executeStatement('UPDATE saas_sync_jobs SET lease_until=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE id=?',[$m->jobId]);
check(!$execution->heartbeat($m,$token),'Expired lease renewed');
check((new TenantSyncRecovery($db))->tick()['requeued']===1,'Recovery failed');
check(!$execution->finish($m,true,$token),'Stale worker completed job');
check((int)$db->fetchOne('SELECT COUNT(*) FROM saas_sync_product_registry WHERE organization_id=? AND missing_since IS NULL',[$b->organizationId])===250,'Foreign registry changed');
// A provider 503 must requeue, then a later delivery succeeds.
$retry=reserve($jobs,$db,$fixtures,'tenant-b');
control($secret,['tenant'=>'tenant-b','action'=>'fault','code'=>503,'count'=>1]);
deliver($transport,$runner,$retry);
$row=detail($db,$retry);
check($row['status']==='queued'&&$row['last_error_code']==='provider_unavailable'&&(int)$row['attempt_count']===1,'Temporary failure not retried');
check($row['retry_at']!==null&&$row['execution_token']===null,'Retry metadata missing');
check($execution->claim($retry)===null,'Premature retry accepted');
$db->executeStatement('UPDATE saas_sync_jobs SET retry_at=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE id=?',[$retry->jobId]);
deliver($transport,$runner,$retry);
check(detail($db,$retry)['status']==='completed'&&(int)detail($db,$retry)['attempt_count']===2,'Retry delivery failed');
echo "MySQL and AMQP synchronization contracts passed.\n";
