<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Catalog\Application\Media\ManageMedia;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:catalog:media:cleanup',description:'Inspect or retry cleanup of incomplete uploads and deletions')]
final class CleanupMediaCommand extends Command {
 public function __construct(private readonly Connection $db,private readonly ManageMedia $media){parent::__construct();}
 protected function configure():void{$this->addOption('apply',null,InputOption::VALUE_NONE,'Delete eligible incomplete records and their objects');}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  $rows=$this->db->fetchAllAssociative("SELECT id,product_id,status FROM catalog_media WHERE status IN ('pending','deleting') AND created_at<UTC_TIMESTAMP()-INTERVAL 24 HOUR ORDER BY created_at LIMIT 100");
  $failed=0;
  foreach($rows as $r){
   $output->writeln($r['id'].' '.$r['status']);
   if(!$input->getOption('apply'))continue;
   $lock='media:'.$r['product_id'];if(!$this->db->fetchOne('SELECT GET_LOCK(?,0)',[$lock]))continue;
   try{
    if($this->db->fetchOne("SELECT id FROM catalog_media WHERE id=? AND status IN ('pending','deleting') AND created_at<UTC_TIMESTAMP()-INTERVAL 24 HOUR",[$r['id']]))$this->media->remove($r['product_id'],$r['id']);
   }catch(\Throwable){$failed++;$output->writeln('<error>Cleanup failed; record retained</error>');}finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',[$lock]);}
  }
  $output->writeln(count($rows).' candidates; '.$failed.' failures; '.($input->getOption('apply')?'apply':'dry-run'));
  return $failed?self::FAILURE:self::SUCCESS;
 }
}
