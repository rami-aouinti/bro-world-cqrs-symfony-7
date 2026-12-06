<?php
declare(strict_types=1);
namespace App\Homepage\Infrastructure;
use Symfony\Component\Cache\Adapter\RedisAdapter;
final class PublicCache {
 private ?RedisAdapter $adapter=null;
 public function __construct(private readonly string $dsn){}
 private function pool():RedisAdapter{return $this->adapter ??= new RedisAdapter(RedisAdapter::createConnection($this->dsn,['timeout'=>0.25,'read_timeout'=>0.25]),'homepage_public_v1',30);}
 public function get(string $path):?array {
  try{$item=$this->pool()->getItem(hash('sha256',$path));return $item->isHit()&&is_array($item->get())?$item->get():null;}catch(\Throwable){return null;}
 }
 public function put(string $path,array $value):void {
  try{$pool=$this->pool();$item=$pool->getItem(hash('sha256',$path));$item->set($value)->expiresAfter(30);$pool->save($item);}catch(\Throwable){}
 }
}
