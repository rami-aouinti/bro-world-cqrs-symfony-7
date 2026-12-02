<?php
declare(strict_types=1);
namespace App\Billing\Infrastructure\CreditNote;
use App\Billing\Application\CreditNote\GetCreditOverview;
use App\Shared\Application\Query\QueryHandlerInterface;
use Doctrine\DBAL\Connection;
final readonly class GetCreditOverviewHandler implements QueryHandlerInterface
{
    public function __construct(private Connection $db) {}
    public function __invoke(GetCreditOverview $query): ?array
    {
        return $this->db->transactional(function () use ($query): ?array {
            $snapshot=$this->db->fetchOne('SELECT snapshot FROM billing_invoices WHERE id=?',[$query->invoiceId]);
            if($snapshot===false)return null;
            $invoice=json_decode($snapshot,true,32,JSON_THROW_ON_ERROR);
            $balances=$this->db->fetchAllKeyValue('SELECT line_number,net_minor FROM billing_credit_balances WHERE invoice_id=?',[$query->invoiceId]);
            $lines=[];
            foreach($invoice['lines'] as $i=>$line){
                $credited=(int)($balances[$i+1]??0);
                $lines[]=['line'=>$i+1,'description'=>$line['description'],'net_minor'=>$line['net_minor'],'credited_minor'=>$credited,'remaining_minor'=>max(0,(int)$line['net_minor']-$credited)];
            }
            $sql='SELECT id,number,issued_at,snapshot FROM billing_credit_notes WHERE invoice_id=?';
            $params=[$query->invoiceId];
            if($query->beforeId!==null){
                $sql.=' AND number < (SELECT number FROM billing_credit_notes WHERE invoice_id=? AND id=?)';
                $params[]=$query->invoiceId;$params[]=$query->beforeId;
            }
            $rows=$this->db->fetchAllAssociative($sql.' ORDER BY number DESC LIMIT 26',$params);
            $items=array_map(static function(array $row):array{
                $row['snapshot']=json_decode($row['snapshot'],true,32,JSON_THROW_ON_ERROR);
                $row['issued_at']=str_replace(' ','T',$row['issued_at']).'Z';
                return $row;
            },array_slice($rows,0,25));
            return ['currency'=>$invoice['currency'],'lines'=>$lines,'items'=>$items,'next_before'=>count($rows)>25?$items[24]['id']:null];
        });
    }
}
