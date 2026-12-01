<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final readonly class PaymentMetricsController
{
    public function __construct(private Connection $db){}
    #[Route('/payments/metrics',methods:['GET'],priority:20)]
    public function metrics(Request $request):Response
    {
        $secret=getenv('COMMERCE_INTERNAL_SECRET');
        if (!$secret||!hash_equals($secret,$request->headers->get('X-Commerce-Secret',''))) return new Response('',403);
        $lines=['# TYPE payment_records gauge'];
        foreach ($this->db->fetchAllAssociative('SELECT status,COUNT(*) AS n FROM shop_payments GROUP BY status') as $row) {
            if (in_array($row['status'],['authorized','declined','captured','cancelled','partially_refunded','refunded'],true)) $lines[]='payment_records{status="'.$row['status'].'"} '.(int)$row['n'];
        }
        $lines[]='# TYPE payment_outbox_pending gauge';
        $lines[]='payment_outbox_pending '.(int)$this->db->fetchOne('SELECT COUNT(*) FROM payment_outbox WHERE published_at IS NULL');
        $lines[]='# TYPE payment_outbox_oldest_seconds gauge';
        $lines[]='payment_outbox_oldest_seconds '.max(0,(int)$this->db->fetchOne('SELECT COALESCE(TIMESTAMPDIFF(SECOND,MIN(created_at),UTC_TIMESTAMP()),0) FROM payment_outbox WHERE published_at IS NULL'));
        $lines[]='# TYPE payment_webhook_receipts gauge';
        $lines[]='payment_webhook_receipts '.(int)$this->db->fetchOne('SELECT COUNT(*) FROM payment_webhook_inbox');
        return new Response(implode("\n",$lines)."\n",200,['Content-Type'=>'text/plain; version=0.0.4']);
    }
}
