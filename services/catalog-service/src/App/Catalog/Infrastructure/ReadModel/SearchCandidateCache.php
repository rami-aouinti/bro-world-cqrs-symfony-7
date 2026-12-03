<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\ReadModel;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Psr\Log\LoggerInterface;
final class SearchCandidateCache {
 private ?RedisAdapter $pool=null;
 private function pool():RedisAdapter{return $this->pool??=new RedisAdapter(RedisAdapter::createConnection($this->redisDsn,['timeout'=>0.3,'read_timeout'=>0.3]),'catalog_search_v1',15);}
 public function invalidate():void{
  try{if(!$this->pool()->save($this->pool()->getItem('generation')->set(bin2hex(random_bytes(16)))->expiresAfter(0)))throw new \RuntimeException('Redis generation update failed');}
  catch(\Throwable $e){$this->logger->warning('Catalog candidate cache invalidation unavailable',['exception_class'=>$e::class]);}
 }
 public function __construct(private readonly string $redisDsn,private readonly LoggerInterface $logger){}
 // Only candidate IDs and truncation metadata are cached, never visibility, price or private data.
 public function remember(string $kind,string $term,callable $load):array{
  try{
   $pool=$this->pool();
   $generation=$pool->getItem('generation');
   $item=$pool->getItem(hash('sha256',serialize([$generation->isHit()?$generation->get():'initial',$kind,$term])));
   if($item->isHit()&&is_array($item->get()))return $item->get();
  }catch(\Throwable){return $load();}
  // Do not cache failures or invoke the expensive loader twice.
  $result=$load();
  try{$pool->save($item->set($result));}catch(\Throwable){}
  return $result;
 }
}
