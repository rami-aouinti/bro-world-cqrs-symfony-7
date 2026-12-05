<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class ScheduleStore
{
    public function __construct(private Connection $db,private JobStore $jobs){}
    public function list():array{return $this->db->fetchAllAssociative('SELECT s.*,c.name,c.connector FROM integration_schedules s JOIN integration_connections c ON c.id=s.connection_id ORDER BY c.name LIMIT 200');}
    public function save(string $id,array $data):array
    {
        $operation=$data['operation']??null;$minutes=$data['interval_minutes']??null;$enabled=$data['enabled']??null;
        if(!Uuid::isValid($id)||!in_array($operation,['products.stage','products.delta'],true)||!is_int($minutes)||$minutes<15||$minutes>10080||!is_bool($enabled))throw new \InvalidArgumentException('Invalid schedule');
        return $this->db->transactional(function()use($id,$operation,$minutes,$enabled):array{
            $row=$this->db->fetchAssociative('SELECT connector,enabled FROM integration_connections WHERE id=? FOR UPDATE',[$id]);
            if(!$row||($enabled&&!(bool)$row['enabled'])||($operation==='products.delta'&&!in_array($row['connector'],['shopware','pimcore'],true)))throw new \InvalidArgumentException('Connection unavailable or operation unsupported');
            $this->db->executeStatement("INSERT INTO integration_schedules (connection_id,operation,interval_minutes,enabled,next_run_at) VALUES (?,?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL $minutes MINUTE)) ON DUPLICATE KEY UPDATE operation=VALUES(operation),interval_minutes=VALUES(interval_minutes),enabled=VALUES(enabled),next_run_at=VALUES(next_run_at),last_error=NULL",[$id,$operation,$minutes,(int)$enabled]);
            return $this->db->fetchAssociative('SELECT * FROM integration_schedules WHERE connection_id=?',[$id]);
        });
    }
    public function tick():int
    {
        $ids=$this->db->fetchFirstColumn('SELECT connection_id FROM integration_schedules WHERE enabled=1 AND next_run_at<=UTC_TIMESTAMP() ORDER BY next_run_at LIMIT 20');
        $count=0;
        foreach($ids as $id){
            $count+=(int)$this->db->transactional(function()use($id):bool{
                $connection=$this->db->fetchAssociative('SELECT enabled FROM integration_connections WHERE id=? FOR UPDATE',[$id]);
                $s=$this->db->fetchAssociative('SELECT * FROM integration_schedules WHERE connection_id=? AND enabled=1 AND next_run_at<=UTC_TIMESTAMP() FOR UPDATE',[$id]);
                if(!$s)return false;
                $error=null;$job=null;
                if(!$connection||!(bool)$connection['enabled'])$error='connection_disabled';
                elseif($this->db->fetchOne("SELECT id FROM integration_jobs WHERE connection_id=? AND operation IN ('products.stage','products.delta') AND status IN ('queued','running') LIMIT 1",[$id]))$error='job_active';
                else{
                    try{$job=$this->jobs->enqueue($id,$s['operation'],'schedule:'.hash('sha256',$id.'|'.$s['next_run_at']));}
                    catch(\InvalidArgumentException|\DomainException){$error='job_not_eligible';}
                }
                $minutes=(int)$s['interval_minutes'];
                $this->db->executeStatement("UPDATE integration_schedules SET next_run_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL $minutes MINUTE),last_job_id=COALESCE(?,last_job_id),last_error=? WHERE connection_id=?",[$job['id']??null,$error,$id]);
                return $job!==null;
            });
        }
        return $count;
    }
}
