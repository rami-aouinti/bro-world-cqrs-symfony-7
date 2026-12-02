<?php
declare(strict_types=1);
namespace App\Billing\Application\Document;
use App\Shared\Contract\Billing\InvoiceEmailRequested;
use Doctrine\DBAL\Connection;

final readonly class AutomaticInvoiceEmail
{
    public function __construct(private Connection $db) {}

    /** Called under the document row lock, in the same transaction. */
    public function enqueueIfReady(string $id): void
    {
        $row=$this->db->fetchAssociative('SELECT i.number,d.ready_at,d.verified_recipient FROM billing_invoice_documents d JOIN billing_invoices i ON i.id=d.invoice_id WHERE d.invoice_id=? FOR UPDATE',[$id]);
        if(!$row||$row['ready_at']===null||$row['verified_recipient']===null)return;
        $this->db->executeStatement('INSERT INTO billing_invoice_outbox (invoice_id,event_type,occurred_at,payload) VALUES (?,?,UTC_TIMESTAMP(6),?) ON DUPLICATE KEY UPDATE event_type=billing_invoice_outbox.event_type',[$id,InvoiceEmailRequested::ROUTING_KEY,json_encode(['invoice_number'=>$row['number'],'recipient'=>$row['verified_recipient'],'payment_confirmed'=>true],JSON_THROW_ON_ERROR)]);
        $this->db->update('billing_invoice_documents',['verified_recipient'=>null],['invoice_id'=>$id]);
    }

    public function register(string $id, mixed $recipient): void
    {
        if(!is_string($recipient)||strlen($recipient)>254||!filter_var($recipient,FILTER_VALIDATE_EMAIL))return;
        $this->db->executeStatement('UPDATE billing_invoice_documents SET verified_recipient=COALESCE(verified_recipient,?) WHERE invoice_id=?',[$recipient,$id]);
        $this->enqueueIfReady($id);
    }
}
