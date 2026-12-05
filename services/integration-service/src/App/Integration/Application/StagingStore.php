<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
final readonly class StagingStore
{
    public function __construct(private Connection $db) {}
    public function checkpoint(string $job): array
    {
        return $this->db->fetchAssociative('SELECT next_page,invalid_count,completed FROM integration_checkpoints WHERE job_id=?',[$job])?:['next_page'=>1,'invalid_count'=>0,'completed'=>0];
    }
    public function savePage(array $job,int $page,array $items,int $invalid,bool $completed): void
    {
        $this->db->transactional(function()use($job,$page,$items,$invalid,$completed):void{
            $lease=$this->db->fetchOne("SELECT id FROM integration_jobs WHERE id=? AND status='running' AND lease_token=? AND lease_until>UTC_TIMESTAMP(6) FOR UPDATE",[$job['id'],$job['lease_token']]);
            if(!$lease)throw new \RuntimeException('Worker lease lost');
            $checkpoint=$this->checkpoint($job['id']);
            if((int)$checkpoint['next_page']!==$page||(int)$checkpoint['completed']!==0)throw new \RuntimeException('Checkpoint conflict');
            foreach($items as $item){
                $this->db->executeStatement('INSERT INTO integration_staged_products (job_id,external_id,payload) VALUES (?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload)',[$job['id'],$item['external_id'],json_encode($item,JSON_THROW_ON_ERROR)]);
            }
            $this->db->executeStatement('INSERT INTO integration_checkpoints (job_id,next_page,invalid_count,completed) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE next_page=VALUES(next_page),invalid_count=VALUES(invalid_count),completed=VALUES(completed)',[$job['id'],$page+1,(int)$checkpoint['invalid_count']+$invalid,(int)$completed]);
            $this->db->executeStatement('UPDATE integration_jobs SET lease_until=DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 120 SECOND) WHERE id=?',[$job['id']]);
        });
    }
    public function summary(string $job): array
    {
        $c=$this->checkpoint($job);
        return ['mode'=>'staging','pages'=>(int)$c['next_page']-1,'valid'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM integration_staged_products WHERE job_id=?',[$job]),'invalid'=>(int)$c['invalid_count'],'completed'=>(bool)$c['completed']];
    }
    public function products(string $job,int $page): array
    {
        $offset=(max(1,min(100000,$page))-1)*50;
        $rows=$this->db->fetchFirstColumn("SELECT payload FROM integration_staged_products WHERE job_id=? ORDER BY external_id LIMIT 50 OFFSET $offset",[$job]);
        return array_map(static fn(string $json)=>json_decode($json,true,512,JSON_THROW_ON_ERROR),$rows);
    }
}
