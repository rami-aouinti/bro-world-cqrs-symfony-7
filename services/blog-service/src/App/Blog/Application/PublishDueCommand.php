<?php
declare(strict_types=1);
namespace App\Blog\Application;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name: 'app:cms:publish-due', description: 'Publish scheduled CMS revisions')]
final class PublishDueCommand extends Command
{
    public function __construct(private readonly PublicationSchedule $schedule) { parent::__construct(); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->schedule->publishDue();
        $output->writeln(json_encode($result, JSON_THROW_ON_ERROR));
        return $result['failed'] ? Command::FAILURE : Command::SUCCESS;
    }
}
