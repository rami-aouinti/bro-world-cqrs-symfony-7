<?php
declare(strict_types=1);
namespace UI\Console;
use App\Integration\Application\JobRunner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name:'integration:jobs:work',description:'Process durable integration jobs for up to one hour')]
final class JobWorkerCommand extends Command
{
    public function __construct(private readonly JobRunner $runner) { parent::__construct(); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $until=time()+3600;
        $stop=false;
        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM,static function() use (&$stop): void {$stop=true;});
            pcntl_signal(SIGINT,static function() use (&$stop): void {$stop=true;});
        }
        while (!$stop && time()<$until) {
            if (!$this->runner->runOne()) sleep(2);
        }
        return self::SUCCESS;
    }
}
