<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class SnapshotComparison
{
    public function __construct(private Connection $db){}
    private function connection(string $job): string
    {
        if(!Uuid::isValid($job))throw new \InvalidArgumentException('Invalid job ID');
        $id=$this->db->fetchOne("SELECT j.connection_id FROM integration_jobs j JOIN integration_checkpoints k ON k.job_id=j.id WHERE j.id=? AND j.operation='products.stage' AND j.status='succeeded' AND k.completed=1 AND k.invalid_count=0",[$job]);
        if(!$id)throw new \InvalidArgumentException('Completed staging job without invalid rows required');
        return $id;
    }
    public static function classify(?array $before,?array $after): string
    {
        if($before===null)return 'added';
        if($after===null)return 'missing';
        foreach(['sku','name','stock','active'] as $field){
            if(($before[$field]??null)!==($after[$field]??null))return 'changed';
        }
        return 'unchanged';
    }
    public function compare(string $baseline,string $current,int $page):array
    {
        if($baseline===$current||$this->connection($baseline)!==$this->connection($current))throw new \InvalidArgumentException('Two different snapshots of the same connection required');
        $page=max(1,min(100000,$page));$offset=($page-1)*100;
        $rows=$this->db->fetchAllAssociative("SELECT ids.external_id,b.payload AS before_payload,n.payload AS after_payload FROM (SELECT external_id FROM integration_staged_products WHERE job_id=? UNION SELECT external_id FROM integration_staged_products WHERE job_id=?) ids LEFT JOIN integration_staged_products b ON b.job_id=? AND b.external_id=ids.external_id LEFT JOIN integration_staged_products n ON n.job_id=? AND n.external_id=ids.external_id ORDER BY ids.external_id LIMIT 101 OFFSET $offset",[$baseline,$current,$baseline,$current]);
        $more=count($rows)>100;$items=[];
        foreach(array_slice($rows,0,100) as $row){
            $before=$row['before_payload']===null?null:json_decode($row['before_payload'],true,512,JSON_THROW_ON_ERROR);
            $after=$row['after_payload']===null?null:json_decode($row['after_payload'],true,512,JSON_THROW_ON_ERROR);
            $items[]=['external_id'=>$row['external_id'],'change'=>self::classify($before,$after),'before'=>$before,'after'=>$after];
        }
        return ['baseline'=>$baseline,'current'=>$current,'page'=>$page,'has_more'=>$more,'items'=>$items,'mode'=>'comparison_only'];
    }
}
