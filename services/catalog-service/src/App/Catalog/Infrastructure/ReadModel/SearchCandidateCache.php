<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\ReadModel;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Psr\Log\LoggerInterface;
final class SearchCandidateCache {
 private ?RedisAdapter $pool=null;
 public function __construct(private readonly string $redisDsn,private readonly LoggerInterface $logger){}
 // Only candidate IDs and truncation metadata are cached, never visibility, price or private data.
 public function remember(string $kind,string $term,callable $load):array{
  try{
   $pool=$this->pool??=new RedisAdapter(RedisAdapter::createConnection($this->redisDsn,['timeout'=>0.3,'read_timeout'=>0.3]),'catalog_search_v1',15);
   $item=$pool->getItem(hash('sha256',$kind.':'.$term));
   if($item->isHit()&&is_array($item->get()))return $item->get();
  }catch(\Throwable){return $load();}
  // Do not cache failures or invoke the expensive loader twice.
  $result=$load();
  try{$pool->save($item->set($result));}catch(\Throwable){}
  return $result;
 }
}
