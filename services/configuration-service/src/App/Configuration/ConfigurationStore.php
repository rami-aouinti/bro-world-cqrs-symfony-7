<?php
declare(strict_types=1);
namespace App\Configuration;
use Doctrine\DBAL\Connection;
final readonly class ConfigurationStore {
 public function __construct(private Connection $db,private ConfigurationValidator $validator){}
 public function read():array{
  $r=$this->db->fetchAssociative('SELECT settings,version,updated_at FROM shop_configuration WHERE id=1');if(!$r)throw new \RuntimeException('Configuration missing');
  return ['settings'=>json_decode($r['settings'],true,512,JSON_THROW_ON_ERROR),'version'=>(int)$r['version'],'updatedAt'=>$r['updated_at']];
 }
 public function save(array $input):array{
  if(!is_int($input['version']??null)||!is_array($input['settings']??null))throw new \InvalidArgumentException('Settings and version required');
  $settings=$this->validator->validate($input['settings']);$version=$input['version'];
  if(!$this->db->update('shop_configuration',['settings'=>json_encode($settings,JSON_THROW_ON_ERROR),'version'=>$version+1,'updated_at'=>gmdate('Y-m-d H:i:s')],['id'=>1,'version'=>$version]))throw new \DomainException('Configuration changed; reload before saving');
  return $this->read();
 }
}
