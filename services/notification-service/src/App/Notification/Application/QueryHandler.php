<?php
declare(strict_types=1);
namespace App\Notification\Application;
use Doctrine\DBAL\Connection;
final readonly class QueryHandler {
 public function __construct(private Connection $db){}
 public function get(string $id,string $actor):?array{
  $row=$this->db->fetchAssociative('SELECT id,channel,status,attempts,created_at,completed_at FROM notifications WHERE id=? AND actor_hash=?',[$id,$actor]);return $row?:null;
 }
 public function list(string $actor,int $page):array{return $this->db->fetchAllAssociative('SELECT id,channel,status,attempts,created_at,completed_at FROM notifications WHERE actor_hash=? ORDER BY created_at DESC,id LIMIT 50 OFFSET '.(50*($page-1)),[$actor]);}
}
