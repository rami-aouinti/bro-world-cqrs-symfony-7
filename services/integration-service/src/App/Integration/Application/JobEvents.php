<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class JobEvents
{
    public function __construct(private Connection $db) {}
    /** Must be called inside the same transaction as the job state change. */
    public function record(string $id): void
    {
        if (!$this->db->isTransactionActive()) throw new \LogicException('Job event requires a transaction');
        $job=$this->db->fetchAssociative('SELECT event_version,status FROM integration_jobs WHERE id=? FOR UPDATE',[$id]);
        if (!$job) throw new \LogicException('Job not found');
        $version=(int)$job['event_version']+1;
        $this->db->update('integration_jobs',['event_version'=>$version],['id'=>$id]);
        $this->db->insert('enterprise_outbox',[
            'event_id'=>Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:enterprise:integration:'.$id.':'.$version)->toString(),'record_id'=>$id,'version'=>$version,
            'status'=>$job['status'],'created_at'=>gmdate('Y-m-d H:i:s'),'available_at'=>gmdate('Y-m-d H:i:s'),
        ]);
    }
}
