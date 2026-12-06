<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Analytics;

use App\Reporting\Application\Analytics\AnalyticsReader;
use App\Reporting\Application\Analytics\GetAnalytics;
use App\Shared\Application\UtcDateRange;
use App\Shared\Contract\Reporting\CommerceReported;
use Doctrine\DBAL\Connection;

final readonly class DbalAnalyticsReader implements AnalyticsReader
{
    public function __construct(private Connection $db) {}

    public function read(GetAnalytics $query): array
    {
        return $this->db->transactional(function () use ($query): array {
            $creditsAvailable = $this->db->fetchOne(
                'SELECT 1 FROM reporting_commerce_fact WHERE type = ? LIMIT 1',
                [CommerceReported::CREDIT],
            ) !== false;

            return [
                'timezone' => 'UTC',
                'group' => $query->group,
                'current' => $this->period($query->range, $query, $creditsAvailable),
                'comparison' => $query->comparison === null ? null : $this->period($query->comparison, $query, $creditsAvailable),
            ];
        });
    }

    private function period(UtcDateRange $range, GetAnalytics $query, bool $creditsAvailable): array
    {
        $conditions = 'day_utc >= ? AND day_utc < ?';
        $params = [$range->from, $range->to];
        if ($query->currency !== null) {
            $conditions .= ' AND currency = ?';
            $params[] = $query->currency;
        }

        $format = match ($query->group) {
            'day' => '%Y-%m-%d',
            'month' => '%Y-%m',
            'year' => '%Y',
        };
        $group = "DATE_FORMAT(day_utc, '$format')";
        $paymentSql = "SELECT $group AS bucket, currency, SUM(amount_minor) AS captured,
                       SUM(refunded_minor) AS refunded, SUM(capture_count) AS captures, SUM(refund_count) AS refunds
                       FROM reporting_daily_capture WHERE $conditions GROUP BY bucket, currency";
        $commerceSql = "SELECT $group AS bucket, currency, type, SUM(amount_minor) AS amount, COUNT(*) AS operations
                        FROM reporting_commerce_fact WHERE $conditions GROUP BY bucket, currency, type";
        $series = $this->db->fetchAllAssociative(
            "SELECT bucket, currency,
                CAST(SUM(captured) AS CHAR) AS capturedMinor, CAST(SUM(refunded) AS CHAR) AS refundedMinor,
                CAST(SUM(captured) - SUM(refunded) AS CHAR) AS netMinor,
                SUM(captures) AS captures, SUM(refunds) AS refunds,
                CAST(SUM(invoiced) AS CHAR) AS invoicedMinor, CAST(SUM(credited) AS CHAR) AS creditedMinor,
                SUM(invoices) AS invoices, SUM(credits) AS credits,
                SUM(orders) AS paidOrders, CAST(SUM(order_amount) AS CHAR) AS paidOrderMinor,
                CAST(ROUND(SUM(order_amount) / NULLIF(SUM(orders), 0)) AS CHAR) AS averageOrderMinor
             FROM (
                SELECT bucket, currency, captured, refunded, captures, refunds, 0 AS invoiced, 0 AS credited,
                    0 AS invoices, 0 AS credits, 0 AS orders, 0 AS order_amount FROM ($paymentSql) payment
                UNION ALL
                SELECT bucket, currency, 0, 0, 0, 0,
                    IF(type = ?, amount, 0), IF(type = ?, amount, 0),
                    IF(type = ?, operations, 0), IF(type = ?, operations, 0),
                    IF(type = ?, operations, 0), IF(type = ?, amount, 0) FROM ($commerceSql) commerce
             ) AS combined GROUP BY bucket, currency ORDER BY bucket, currency",
            [...$params, CommerceReported::INVOICE, CommerceReported::CREDIT, CommerceReported::INVOICE,
                CommerceReported::CREDIT, CommerceReported::ORDER, CommerceReported::ORDER, ...$params],
        );

        if (!$creditsAvailable) {
            foreach ($series as &$row) {
                $row['creditedMinor'] = null;
                $row['credits'] = null;
            }
            unset($row);
        }

        $countries = $this->db->fetchAllAssociative(
            "SELECT country, currency, COUNT(*) AS paidOrders, CAST(SUM(amount_minor) AS CHAR) AS paidOrderMinor
             FROM reporting_commerce_fact WHERE $conditions AND type = ?
             GROUP BY country, currency ORDER BY currency, paidOrders DESC, country",
            [...$params, CommerceReported::ORDER],
        );
        return [
            'from' => $range->from,
            'to' => $range->to,
            'series' => $series,
            'countries' => $countries,
            'sales' => $this->sales($conditions,$params,$group),
            'products' => $this->rank($conditions, $params, "id CHAR(36) PATH '$.productId'"),
            'brands' => $this->rank($conditions, $params, "id CHAR(36) PATH '$.brandId'"),
            'categories' => $this->rank($conditions, $params, "NESTED PATH '$.categoryIds[*]' COLUMNS (id CHAR(36) PATH '$')"),
        ];
    }

    private function sales(string $conditions,array $params,string $group):array
    {
        $from=" FROM reporting_commerce_fact CROSS JOIN JSON_TABLE(line_items, '$[*]' COLUMNS (product_id CHAR(36) PATH '$.productId', promotion_id CHAR(36) PATH '$.pricing.promotionId' NULL ON EMPTY, base_minor BIGINT PATH '$.pricing.baseMinor' NULL ON EMPTY, charged_minor BIGINT PATH '$.pricing.chargedMinor' NULL ON EMPTY, units INT PATH '$.units')) AS line WHERE $conditions AND type=? AND base_minor IS NOT NULL AND charged_minor IS NOT NULL";
        $args=[...$params,CommerceReported::ORDER];
        $series=$this->db->fetchAllAssociative("SELECT $group AS bucket,currency,COUNT(*) AS pricedLines,SUM(IF(base_minor>charged_minor,1,0)) AS discountedLines,CAST(SUM(base_minor-charged_minor) AS CHAR) AS savingsMinor,CAST(SUM(IF(base_minor>charged_minor,charged_minor,0)) AS CHAR) AS discountedRevenueMinor".$from." GROUP BY bucket,currency ORDER BY bucket,currency",$args);
        $promotions=$this->db->fetchAllAssociative("SELECT promotion_id AS id,currency,SUM(units) AS units,CAST(SUM(base_minor-charged_minor) AS CHAR) AS savingsMinor,CAST(SUM(charged_minor) AS CHAR) AS revenueMinor".$from." AND promotion_id IS NOT NULL AND base_minor>charged_minor GROUP BY promotion_id,currency ORDER BY units DESC,promotion_id LIMIT 20",$args);
        $products=$this->db->fetchAllAssociative("SELECT product_id AS id,currency,SUM(units) AS units,CAST(SUM(base_minor-charged_minor) AS CHAR) AS savingsMinor,CAST(SUM(charged_minor) AS CHAR) AS revenueMinor".$from." AND base_minor>charged_minor GROUP BY product_id,currency ORDER BY units DESC,product_id LIMIT 20",$args);
        $brands=$this->salesDimension($conditions,$args,"brand_id CHAR(36) PATH '$.brandId' NULL ON EMPTY",'brand_id');
        $categories=$this->salesDimension($conditions,$args,"NESTED PATH '$.categoryIds[*]' COLUMNS (category_id CHAR(36) PATH '
    }

    private function rank(string $conditions, array $params, string $dimension): array
    {
        return $this->db->fetchAllAssociative(
            "SELECT line.id, currency, SUM(line.units) AS units
             FROM reporting_commerce_fact
             CROSS JOIN JSON_TABLE(line_items, '$[*]' COLUMNS (units INT PATH '$.units', $dimension)) AS line
             WHERE $conditions AND type = ? AND line.id IS NOT NULL
             GROUP BY line.id, currency ORDER BY units DESC, currency, line.id LIMIT 20",
            [...$params, CommerceReported::ORDER],
        );
    }
}
)",'category_id');
        return ['series'=>$series,'promotions'=>$promotions,'products'=>$products,'brands'=>$brands,'categories'=>$categories];
    }

    private function salesDimension(string $conditions,array $args,string $dimension,string $id):array
    {
        return $this->db->fetchAllAssociative("SELECT line.$id AS id,currency,SUM(units) AS units,CAST(SUM(base_minor-charged_minor) AS CHAR) AS savingsMinor,CAST(SUM(charged_minor) AS CHAR) AS revenueMinor
          FROM reporting_commerce_fact CROSS JOIN JSON_TABLE(line_items, '$[*]' COLUMNS (base_minor BIGINT PATH '$.pricing.baseMinor' NULL ON EMPTY, charged_minor BIGINT PATH '$.pricing.chargedMinor' NULL ON EMPTY, units INT PATH '$.units', $dimension)) AS line
          WHERE $conditions AND type=? AND line.$id IS NOT NULL AND base_minor>charged_minor
          GROUP BY line.$id,currency ORDER BY units DESC,line.$id,currency LIMIT 20",$args);
    }

    private function rank(string $conditions, array $params, string $dimension): array
    {
        return $this->db->fetchAllAssociative(
            "SELECT line.id, currency, SUM(line.units) AS units
             FROM reporting_commerce_fact
             CROSS JOIN JSON_TABLE(line_items, '$[*]' COLUMNS (units INT PATH '$.units', $dimension)) AS line
             WHERE $conditions AND type = ? AND line.id IS NOT NULL
             GROUP BY line.id, currency ORDER BY units DESC, currency, line.id LIMIT 20",
            [...$params, CommerceReported::ORDER],
        );
    }
}
