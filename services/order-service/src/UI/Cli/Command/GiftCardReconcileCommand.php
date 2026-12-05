<?php
declare(strict_types=1);
namespace UI\Cli\Command;

use App\Commerce\DigitalPaymentOrchestrator;
use App\Commerce\StripeGiftCardProvider;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name:'app:gift-card:reconcile',description:'Reconcile bound gift card payments without exposing redemption codes')]
final class GiftCardReconcileCommand extends Command
{
    public function __construct(private readonly Connection $db,private readonly DigitalPaymentOrchestrator $payments,private readonly StripeGiftCardProvider $stripe) {parent::__construct();}
    protected function configure():void {$this->addOption('limit',null,InputOption::VALUE_REQUIRED,'Maximum sessions per run','25');}
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        $limit=filter_var($input->getOption('limit'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
        if($limit===false){$output->writeln('Invalid limit (1-100)');return self::INVALID;}
        if(getenv('GIFT_CARD_PURCHASE_ENABLED')!=='1'||!$this->stripe->enabled()){
            $output->writeln('Gift card reconciliation disabled');return self::SUCCESS;
        }
        $lock='gift-card:reconciliation';
        if(!(int)$this->db->fetchOne('SELECT GET_LOCK(?,0)',[$lock]))return self::SUCCESS;
        $success=0;$failed=0;
        try{
            $rows=$this->db->fetchAllAssociative("SELECT s.purchase_id,s.check_failures,p.owner_hash FROM gift_card_payment_sessions s JOIN gift_card_purchases p ON p.id=s.purchase_id WHERE s.provider='stripe' AND p.status IN ('pending_payment','activated') AND (s.next_check_at IS NULL OR s.next_check_at<=UTC_TIMESTAMP()) ORDER BY COALESCE(s.next_check_at,s.created_at),s.purchase_id LIMIT ".$limit);
            foreach($rows as $row){
                try{
                    $result=$this->payments->refresh($row['purchase_id'],$row['owner_hash']);
                    $delay=$result['status']==='activated'?3600:120;
                    $this->db->update('gift_card_payment_sessions',['last_checked_at'=>gmdate('Y-m-d H:i:s'),'next_check_at'=>gmdate('Y-m-d H:i:s',time()+$delay),'check_failures'=>0],['purchase_id'=>$row['purchase_id']]);
                    ++$success;
                    unset($result);
                }catch(\Throwable){
                    $failures=min(20,(int)$row['check_failures']+1);
                    $delay=min(3600,60*(2**min(6,$failures)));
                    $this->db->update('gift_card_payment_sessions',['last_checked_at'=>gmdate('Y-m-d H:i:s'),'next_check_at'=>gmdate('Y-m-d H:i:s',time()+$delay),'check_failures'=>$failures],['purchase_id'=>$row['purchase_id']]);
                    ++$failed;
                }
            }
        }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',[$lock]);}
        $output->writeln(sprintf('Reconciled: %d; failed: %d',$success,$failed));
        return $failed>0?self::FAILURE:self::SUCCESS;
    }
}
