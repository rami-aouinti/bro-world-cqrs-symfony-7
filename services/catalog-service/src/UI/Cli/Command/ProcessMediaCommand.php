<?php
declare(strict_types=1);
namespace UI\Cli\Command;
use App\Catalog\Application\Media\ProcessMedia;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:catalog:media:process',description:'Process one queued image')]
final class ProcessMediaCommand extends Command {
 public function __construct(private readonly ProcessMedia $media){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  $output->writeln($this->media->next()?'Media job processed':'No media job available');return self::SUCCESS;
 }
}
