<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class JobStore
{
    public function __construct(private Connection $db,private JobEvents $events,private MappingStore $mappings) {}
    public function enqueue(string $connection,string $operation,string $key): array
    {
        JobPolicy::operation($operation);
        if (!Uuid::isValid($connection)||!preg_match('/^[a-zA-Z0-9._:-]{1,128}$/D',$key)) throw new \InvalidArgumentException('Invalid connection or idempotency key');
        return $this->db->transactional(function(Connection $db) use ($connection,$operation,$key): array {
            if (!$db->fetchOne('SELECT id FROM integration_connections WHERE id=? FOR UPDATE',[$connection])) throw new \InvalidArgumentException('Connection not found');
            $old=$db->fetchAssociative('SELECT id,operation FROM integration_jobs WHERE connection_id=? AND idempotency_key=?',[$connection,$key]);
            if ($old) {
                if ($old['operation']!==$operation) throw new \DomainException('Idempotency key conflict');
                return $this->get($old['id']);
            }
            if(in_array($operation,['products.stage','products.delta'],true)&&$db->fetchOne("SELECT id FROM integration_jobs WHERE connection_id=? AND operation IN ('products.stage','products.delta') AND status IN ('queued','running') LIMIT 1",[$connection]))throw new \DomainException('Synchronization already active');
            $window=null;
            if($operation==='products.delta'){
                if(!$db->fetchOne('SELECT id FROM integration_connections WHERE id=? AND enabled=1 AND connector IN (\'shopware\',\'pimcore\')',[$connection]))throw new \InvalidArgumentException('Enable connection before delta sync');
                if($db->fetchOne("SELECT id FROM integration_jobs WHERE connection_id=? AND operation IN ('products.stage','products.delta') AND status IN ('queued','running') LIMIT 1",[$connection]))throw new \DomainException('Synchronization already active');
                $baseline=$db->fetchOne("SELECT MAX(CASE WHEN j.operation='products.delta' THEN j.delta_until ELSE j.created_at END) FROM integration_jobs j JOIN integration_checkpoints k ON k.job_id=j.id WHERE j.connection_id=? AND j.operation IN ('products.stage','products.delta') AND j.status='succeeded' AND k.completed=1 AND k.invalid_count=0",[$connection]);
                if(!$baseline)throw new \InvalidArgumentException('Successful full staging baseline required');
                $from=(new \DateTimeImmutable($baseline,new \DateTimeZone('UTC')))->modify('-5 minutes');
                $until=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
                $window=[$from->format('Y-m-d H:i:s.u'),$until->format('Y-m-d H:i:s.u')];
            }
            $id=Uuid::uuid4()->toString();
            $db->executeStatement("INSERT INTO integration_jobs (id,connection_id,operation,status,created_at,idempotency_key,available_at,attempts) VALUES (?,?,?,'queued',UTC_TIMESTAMP(6),?,UTC_TIMESTAMP(6),0)",[$id,$connection,$operation,$key]);
            if($window!==null)$db->update('integration_jobs',['delta_from'=>$window[0],'delta_until'=>$window[1]],['id'=>$id]);
            $db->update('integration_jobs',['mapping_version'=>$this->mappings->latest($connection)['version']],['id'=>$id]);
            $this->events->record($id);
            return $this->get($id);
        });
    }
    public function get(string $id): ?array
    {
        $row=$this->db->fetchAssociative('SELECT id,connection_id,operation,status,attempts,created_at,available_at,finished_at,last_error,result_json,delta_from,delta_until,mapping_version FROM integration_jobs WHERE id=?',[$id]);
        if (!$row) return null;
        $row['result']=$row['result_json']===null?null:json_decode($row['result_json'],true,512,JSON_THROW_ON_ERROR);
        unset($row['result_json']);
        return $row;
    }
    public function list(): array
    {
        return $this->db->fetchAllAssociative('SELECT id,connection_id,operation,status,attempts,created_at,available_at,finished_at,last_error,delta_from,delta_until,mapping_version FROM integration_jobs ORDER BY created_at DESC LIMIT 200');
    }
    public function claim(): ?array
    {
        return $this->db->transactional(function(Connection $db): ?array {
            $expired=$db->fetchFirstColumn("SELECT id FROM integration_jobs WHERE status='running' AND lease_until<UTC_TIMESTAMP(6) AND attempts>=? ORDER BY lease_until LIMIT 100 FOR UPDATE SKIP LOCKED",[JobPolicy::MAX_ATTEMPTS]);
            foreach ($expired as $id) {
                $db->executeStatement("UPDATE integration_jobs SET status='failed',finished_at=UTC_TIMESTAMP(6),lease_token=NULL,lease_until=NULL,last_error='Worker lease expired' WHERE id=?",[$id]);
                $this->events->record($id);
            }
            $row=$db->fetchAssociative("SELECT id,connection_id,operation,attempts,delta_from,delta_until,mapping_version FROM integration_jobs WHERE attempts<? AND ((status='queued' AND available_at<=UTC_TIMESTAMP(6)) OR (status='running' AND lease_until<UTC_TIMESTAMP(6))) ORDER BY available_at,id LIMIT 1 FOR UPDATE SKIP LOCKED",[JobPolicy::MAX_ATTEMPTS]);
            if (!$row) return null;
            $token=Uuid::uuid4()->toString();
            $db->executeStatement("UPDATE integration_jobs SET status='running',attempts=attempts+1,lease_token=?,lease_until=DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 120 SECOND) WHERE id=?",[$token,$row['id']]);
            $this->events->record($row['id']);
            return [...$row,'attempts'=>(int)$row['attempts']+1,'lease_token'=>$token];
        });
    }
    public function finish(array $job,bool $success,?array $result=null): void
    {
        $failed=!$success && $job['attempts']>=JobPolicy::MAX_ATTEMPTS;
        $status=$success?'succeeded':($failed?'failed':'queued');
        $delay=JobPolicy::delay($job['attempts']);
        $this->db->transactional(function () use ($job,$success,$result,$status,$delay): void {
        $changed=$this->db->executeStatement("UPDATE integration_jobs SET status=?,available_at=DATE_ADD(UTC_TIMESTAMP(6),INTERVAL $delay SECOND),finished_at=IF(?='queued',NULL,UTC_TIMESTAMP(6)),last_error=?,result_json=?,lease_token=NULL,lease_until=NULL WHERE id=? AND status='running' AND lease_token=? AND lease_until>UTC_TIMESTAMP(6)",[$status,$status,$success?null:'Integration operation failed',$success&&$result!==null?json_encode($result,JSON_THROW_ON_ERROR):null,$job['id'],$job['lease_token']]);
        if ($changed===1) $this->events->record($job['id']);
        });
    }
    public function replay(string $id): bool
    {
        return $this->db->transactional(function () use ($id): bool {
        $changed=$this->db->executeStatement("UPDATE integration_jobs SET status='queued',attempts=0,available_at=UTC_TIMESTAMP(6),finished_at=NULL,last_error=NULL,result_json=NULL,lease_token=NULL,lease_until=NULL WHERE id=? AND status='failed'",[$id])===1;
        if ($changed) $this->events->record($id);
        return $changed;
        });
    }
}
