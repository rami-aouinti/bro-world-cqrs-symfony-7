<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller\Catalog;

use App\Catalog\Infrastructure\Monitoring\CatalogWorkerMetrics;
use App\Catalog\Infrastructure\Monitoring\CatalogCacheMetrics;
use App\Catalog\Infrastructure\Monitoring\CatalogStorageMetrics;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final readonly class CatalogMetricsController
{
    public function __construct(private Connection $db, private ?CatalogWorkerMetrics $workerMetrics = null, private ?CatalogCacheMetrics $cacheMetrics = null, private ?CatalogStorageMetrics $storageMetrics = null) {}

    #[Route('/internal/catalog/metrics', methods: ['GET'])]
    public function metrics(): Response
    {
        $lines = ['# TYPE catalog_products gauge'];
        foreach ($this->db->fetchAllAssociative('SELECT status, COUNT(*) AS n FROM catalog_products GROUP BY status') as $row) {
            if (in_array($row['status'], ['draft', 'in_review', 'approved', 'published', 'suspended', 'archived'], true)) {
                $lines[] = 'catalog_products{status="'.$row['status'].'"} '.(int) $row['n'];
            }
        }

        foreach (['catalog_outbox', 'catalog_pricing_outbox'] as $table) {
            $row = $this->db->fetchAssociative(
                "SELECT COUNT(*) AS pending, COALESCE(TIMESTAMPDIFF(SECOND, MIN(created_at), UTC_TIMESTAMP()), 0) AS oldest_seconds
                 FROM $table WHERE published_at IS NULL"
            );
            $lines[] = '# TYPE '.$table.'_pending gauge';
            $lines[] = $table.'_pending '.(int) $row['pending'];
            $lines[] = '# TYPE '.$table.'_oldest_seconds gauge';
            $lines[] = $table.'_oldest_seconds '.max(0, (int) $row['oldest_seconds']);
        }

        $promotions = $this->db->fetchAssociative(
            'SELECT
             COALESCE(SUM(active=1 AND starts_at<=UTC_TIMESTAMP() AND ends_at>UTC_TIMESTAMP()),0) AS active,
             COALESCE(SUM(active=1 AND starts_at>UTC_TIMESTAMP()),0) AS scheduled,
             COALESCE(SUM(active=1 AND ends_at<=UTC_TIMESTAMP()),0) AS expired,
             COALESCE(SUM(active=0),0) AS disabled
             FROM catalog_promotions'
        );
        $lines[] = '# TYPE catalog_promotions gauge';
        foreach (['active', 'scheduled', 'expired', 'disabled'] as $status) {
            $lines[] = 'catalog_promotions{status="'.$status.'"} '.(int) $promotions[$status];
        }

        $media = [];
        foreach ($this->db->fetchAllAssociative(
            "SELECT processing_status, COUNT(*) AS n FROM catalog_media WHERE status='ready' GROUP BY processing_status"
        ) as $row) {
            $media[$row['processing_status']] = (int) $row['n'];
        }
        $lines[] = '# TYPE catalog_media_jobs gauge';
        foreach (['pending', 'processing', 'ready', 'failed'] as $status) {
            $lines[] = 'catalog_media_jobs{status="'.$status.'"} '.($media[$status] ?? 0);
        }

        $lines[] = '# TYPE catalog_media_variant_bytes gauge';
        $lines[] = 'catalog_media_variant_bytes '.(int) $this->db->fetchOne('SELECT COALESCE(SUM(bytes),0) FROM catalog_media_variants');

        $exports = [];
        foreach ($this->db->fetchAllAssociative(
            "SELECT status, COUNT(*) AS n FROM catalog_export_jobs WHERE expires_at>UTC_TIMESTAMP() GROUP BY status"
        ) as $row) {
            $exports[$row['status']] = (int) $row['n'];
        }
        $lines[] = '# TYPE catalog_export_jobs gauge';
        foreach (['pending', 'processing', 'completed', 'failed'] as $status) {
            $lines[] = 'catalog_export_jobs{status="'.$status.'"} '.($exports[$status] ?? 0);
        }

        if ($this->workerMetrics !== null) {
            array_push($lines, ...$this->workerMetrics->prometheusLines());
        }

        if ($this->cacheMetrics !== null) {
            array_push($lines, ...$this->cacheMetrics->prometheusLines());
        }

        if ($this->storageMetrics !== null) {
            array_push($lines, ...$this->storageMetrics->prometheusLines());
        }

        return new Response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
