<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class SyncPolicyStore
{
    public const FIELDS=['name','description','price','stock','categories','images','attributes','promotions'];
    public const OWNERS=['internal','external','manual'];
    public function __construct(private Connection $db){}
    public static function validate(array $policy):array
    {
        if(count($policy)!==count(self::FIELDS))throw new \InvalidArgumentException('All policy fields required');
        $result=[];
        foreach(self::FIELDS as $field){
            if(!in_array($policy[$field]??null,self::OWNERS,true))throw new \InvalidArgumentException('Invalid owner: '.$field);
            $result[$field]=$policy[$field];
        }
        return $result;
    }
    public function get(string $id):array
    {
        if(!Uuid::isValid($id)||!$this->db->fetchOne('SELECT id FROM integration_connections WHERE id=?',[$id]))throw new \InvalidArgumentException('Connection not found');
        $row=$this->db->fetchAssociative('SELECT policy,version FROM integration_sync_policies WHERE connection_id=?',[$id]);
        return $row?['policy'=>json_decode($row['policy'],true,512,JSON_THROW_ON_ERROR),'version'=>(int)$row['version']]:['policy'=>array_fill_keys(self::FIELDS,'manual'),'version'=>0];
    }
    public function save(string $id,array $policy,int $version):array
    {
        $policy=self::validate($policy);
        return $this->db->transactional(function()use($id,$policy,$version):array{
            if(!$this->db->fetchOne('SELECT id FROM integration_connections WHERE id=? FOR UPDATE',[$id]))throw new \InvalidArgumentException('Connection not found');
            $current=$this->get($id);
            if($current['version']!==$version)throw new \DomainException('Policy version conflict');
            $next=$version+1;
            $this->db->executeStatement('INSERT INTO integration_sync_policies (connection_id,policy,version,updated_at) VALUES (?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE policy=VALUES(policy),version=VALUES(version),updated_at=VALUES(updated_at)',[$id,json_encode($policy,JSON_THROW_ON_ERROR),$next]);
            return ['policy'=>$policy,'version'=>$next];
        });
    }
}
