<?php
declare(strict_types=1);
namespace App\Recommendation\Infrastructure;
use App\Recommendation\Domain\Probe;
use Broadway\EventStore\EventStore;
use Doctrine\DBAL\Connection;
final readonly class ProbeRepository {
 public function __construct(private Connection $db,private EventStore $eventStore){}
 public function save(Probe $probe):void{
  $this->db->transactional(function()use($probe):void{
   $id=$probe->getAggregateRootId();
   $inserted=$this->db->executeStatement('INSERT IGNORE INTO service_probe(id,created_at) VALUES(?,UTC_TIMESTAMP(6))',[$id]);
   if($inserted===1)$this->eventStore->append($id,$probe->getUncommittedEvents());
  });
 }
 public function find(string $id):?array{
  $row=$this->db->fetchAssociative('SELECT id,created_at FROM service_probe WHERE id=?',[$id]);return $row?:null;
 }
}
