<?php
declare(strict_types=1);
namespace App\Recommendation\Infrastructure;

use App\Recommendation\Application\ChangeRecord;
use App\Recommendation\Domain\ProductAssociation;
use Doctrine\DBAL\Connection;

final readonly class RecordRepository
{
    public function __construct(private Connection $db) {}

    public function change(ChangeRecord $command): void
    {
        $id=ProductAssociation::uuid($command->id);
        $this->db->transactional(function () use ($id,$command):void {
            $row=$this->db->fetchAssociative('SELECT * FROM recommendation_records WHERE id=? FOR UPDATE',[$id]);
            if ($command->status===null) {
                $data=ProductAssociation::validate($command->input);
                $payload=json_encode($data,JSON_THROW_ON_ERROR);
                if ($row!==false) {
                    if ($this->decode($row)['data']!=$data) throw new \DomainException('Record ID conflict');
                    return;
                }
                $status=ProductAssociation::INITIAL;
                $version=1;
                $this->db->insert('recommendation_records',['id'=>$id,'status'=>$status,'version'=>$version,'payload'=>$payload,'created_at'=>gmdate('Y-m-d H:i:s'),'updated_at'=>gmdate('Y-m-d H:i:s')]);
            } else {
                if ($row===false) throw new \DomainException('Record not found');
                if ($command->version!==(int)$row['version']) throw new \DomainException('Version conflict');
                ProductAssociation::transition($row['status'],$command->status);
                $status=$command->status;$version=$command->version+1;$payload=$row['payload'];
                $this->db->update('recommendation_records',['status'=>$status,'version'=>$version,'updated_at'=>gmdate('Y-m-d H:i:s')],['id'=>$id]);
            }
            $this->db->insert('recommendation_records_events',['record_id'=>$id,'version'=>$version,'status'=>$status,'actor_hash'=>hash('sha256',$command->actor),'payload'=>$payload,'created_at'=>gmdate('Y-m-d H:i:s')]);
            $eventId=\Ramsey\Uuid\Uuid::uuid5(\Ramsey\Uuid\Uuid::NAMESPACE_URL,'bro-world:enterprise:recommendation:'.$id.':'.$version)->toString();
            $this->db->insert('enterprise_outbox',['event_id'=>$eventId,'record_id'=>$id,'version'=>$version,'status'=>$status,'created_at'=>gmdate('Y-m-d H:i:s'),'available_at'=>gmdate('Y-m-d H:i:s')]);
        });
    }

    private function decode(array $row): array
    {
        $row['version']=(int)$row['version'];
        $row['data']=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
        unset($row['payload']);
        return $row;
    }

    public function find(string $id): ?array
    {
        $row=$this->db->fetchAssociative('SELECT * FROM recommendation_records WHERE id=?',[ProductAssociation::uuid($id)]);
        return $row===false?null:$this->decode($row);
    }

    public function page(int $page): array
    {
        $page=max(1,min(10000,$page));
        return ['items'=>array_map($this->decode(...),$this->db->fetchAllAssociative('SELECT * FROM recommendation_records ORDER BY created_at DESC,id LIMIT 50 OFFSET '.(50*($page-1)))),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM recommendation_records'),'page'=>$page,'limit'=>50];
    }
}
