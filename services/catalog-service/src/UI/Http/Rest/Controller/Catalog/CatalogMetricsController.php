<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
final readonly class CatalogMetricsController {
 public function __construct(private Connection $db){}
 #[Route('/internal/catalog/metrics',methods:['GET'])]
 public function metrics():Response{
  $lines=['# TYPE catalog_products gauge'];
  foreach($this->db->fetchAllAssociative('SELECT status,COUNT(*) AS n FROM catalog_products GROUP BY status') as $r){
   if(in_array($r['status'],['draft','in_review','approved','published','suspended','archived'],true))$lines[]='catalog_products{status="'.$r['status'].'"} '.(int)$r['n'];
  }
  $lines[]='# TYPE catalog_outbox_pending gauge';
  $lines[]='catalog_outbox_pending '.(int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_outbox WHERE published_at IS NULL');
  $lines[]='# TYPE catalog_outbox_oldest_seconds gauge';
  $lines[]='catalog_outbox_oldest_seconds '.max(0,(int)$this->db->fetchOne('SELECT COALESCE(TIMESTAMPDIFF(SECOND,MIN(created_at),UTC_TIMESTAMP()),0) FROM catalog_outbox WHERE published_at IS NULL'));
  $lines[]='# TYPE catalog_pricing_outbox_pending gauge';
  $lines[]='catalog_pricing_outbox_pending '.(int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_pricing_outbox WHERE published_at IS NULL');
  $lines[]='# TYPE catalog_pricing_outbox_oldest_seconds gauge';
  $lines[]='catalog_pricing_outbox_oldest_seconds '.max(0,(int)$this->db->fetchOne('SELECT COALESCE(TIMESTAMPDIFF(SECOND,MIN(created_at),UTC_TIMESTAMP()),0) FROM catalog_pricing_outbox WHERE published_at IS NULL'));
  $lines[]='# TYPE catalog_promotions gauge';
  foreach(['active'=>"active=1 AND starts_at<=UTC_TIMESTAMP() AND ends_at>UTC_TIMESTAMP()", 'scheduled'=>"active=1 AND starts_at>UTC_TIMESTAMP()", 'expired'=>"active=1 AND ends_at<=UTC_TIMESTAMP()", 'disabled'=>"active=0"] as $status=>$condition){
   $lines[]='catalog_promotions{status="'.$status.'"} '.(int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_promotions WHERE '.$condition);
  }
  $lines[]='# TYPE catalog_media_jobs gauge';
  foreach(['pending','processing','ready','failed'] as $s)$lines[]='catalog_media_jobs{status="'.$s.'"} '.(int)$this->db->fetchOne("SELECT COUNT(*) FROM catalog_media WHERE status='ready' AND processing_status=?",[$s]);
  $lines[]='# TYPE catalog_media_variant_bytes gauge';
  $lines[]='catalog_media_variant_bytes '.(int)$this->db->fetchOne('SELECT COALESCE(SUM(bytes),0) FROM catalog_media_variants');
  return new Response(implode("\n",$lines)."\n",200,['Content-Type'=>'text/plain; version=0.0.4; charset=UTF-8','Cache-Control'=>'no-store']);
 }
}
