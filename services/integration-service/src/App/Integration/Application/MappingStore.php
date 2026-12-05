<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class MappingStore
{
    public function __construct(private Connection $db){}
    public function latest(string $id):array
    {
        if(!Uuid::isValid($id)||!$this->db->fetchOne('SELECT id FROM integration_connections WHERE id=?',[$id]))throw new \InvalidArgumentException('Connection not found');
        $row=$this->db->fetchAssociative('SELECT version,rules FROM integration_mappings WHERE connection_id=? ORDER BY version DESC LIMIT 1',[$id]);
        return $row?['version'=>(int)$row['version'],'rules'=>json_decode($row['rules'],true,512,JSON_THROW_ON_ERROR)]:['version'=>0,'rules'=>MappingRules::defaults()];
    }
    public function version(string $id,int $version):array
    {
        if($version===0)return MappingRules::defaults();
        $raw=$this->db->fetchOne('SELECT rules FROM integration_mappings WHERE connection_id=? AND version=?',[$id,$version]);
        if(!$raw)throw new \RuntimeException('Mapping version unavailable');
        return json_decode($raw,true,512,JSON_THROW_ON_ERROR);
    }
    public function save(string $id,int $version,array $rules):array
    {
        $rules=MappingRules::validate($rules);
        return $this->db->transactional(function()use($id,$version,$rules):array{
            if(!Uuid::isValid($id)||!$this->db->fetchOne('SELECT id FROM integration_connections WHERE id=? FOR UPDATE',[$id]))throw new \InvalidArgumentException('Connection not found');
            $current=$this->latest($id);
            if($current['version']!==$version)throw new \DomainException('Mapping version conflict');
            $next=$version+1;
            $this->db->insert('integration_mappings',['connection_id'=>$id,'version'=>$next,'rules'=>json_encode($rules,JSON_THROW_ON_ERROR),'created_at'=>gmdate('Y-m-d H:i:s')]);
            return ['version'=>$next,'rules'=>$rules];
        });
    }
}
