<?php
declare(strict_types=1);
namespace UI\Cli\Command;

use App\Commerce\Checkout;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name:'app:order:mixed-payment:reconcile',description:'Recover existing mixed payment sessions without creating new charges')]
final class MixedPaymentReconcileCommand extends Command
{
    public function __construct(private readonly Connection $db,private readonly Checkout $checkout){parent::__construct();}
    protected function configure():void{$this->addOption('limit',null,InputOption::VALUE_REQUIRED,'Maximum orders per run','10');}
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        $limit=filter_var($input->getOption('limit'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>50]]);
        if($limit===false){$output->writeln('Invalid limit (1-50)');return self::INVALID;}
        if(getenv('ORDER_MIXED_PAYMENT_ENABLED')!=='1'||(getenv('ORDER_REAL_STRIPE_ENABLED')!=='1'&&getenv('ORDER_REAL_PAYPAL_ENABLED')!=='1')){
            $output->writeln('Mixed payment reconciliation disabled');return self::SUCCESS;
        }
        $lock='mixed-payment:reconciliation';
        if(!(int)$this->db->fetchOne('SELECT GET_LOCK(?,0)',[$lock]))return self::SUCCESS;
        $processed=0;$failed=0;$review=0;
        try{
            $providers=array_values(array_filter(['stripe','paypal'],static fn(string $p):bool=>getenv('ORDER_REAL_'.strtoupper($p).'_ENABLED')==='1'));
            $rows=$this->db->fetchAllAssociative("SELECT s.order_id,s.check_failures,o.owner_hash FROM order_external_payment_sessions s JOIN shop_orders o ON o.id=s.order_id JOIN order_tender_allocations t ON t.order_id=s.order_id WHERE s.provider IN (".implode(',',array_fill(0,count($providers),'?')).") AND s.provider_reference IS NOT NULL AND t.status='pending' AND o.status IN ('reserved','authorized','compensating') AND (s.next_check_at IS NULL OR s.next_check_at<=UTC_TIMESTAMP()) ORDER BY COALESCE(s.next_check_at,s.created_at),s.order_id LIMIT ".$limit,$providers);
            foreach($rows as $row){
                try{
                    $result=$this->checkout->advanceMixed($row['order_id'],$row['owner_hash'],false);
                    $requiresReview=($result['external_payment']['status']??null)==='review';
                    $delay=$requiresReview?3600:120;
                    $this->db->update('order_external_payment_sessions',['next_check_at'=>gmdate('Y-m-d H:i:s',time()+$delay),'check_failures'=>0],['order_id'=>$row['order_id']]);
                    ++$processed;
                    if($requiresReview)++$review;
                    unset($result);
                }catch(\Throwable){
                    $failures=min(20,(int)$row['check_failures']+1);
                    $delay=min(3600,60*(2**min(6,$failures)));
                    $this->db->update('order_external_payment_sessions',['next_check_at'=>gmdate('Y-m-d H:i:s',time()+$delay),'check_failures'=>$failures],['order_id'=>$row['order_id']]);
                    ++$failed;
                }
            }
        }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',[$lock]);}
        $output->writeln(sprintf('Mixed orders reconciled: %d; failed: %d; review: %d',$processed,$failed,$review));
        return $failed||$review?self::FAILURE:self::SUCCESS;
    }
}
