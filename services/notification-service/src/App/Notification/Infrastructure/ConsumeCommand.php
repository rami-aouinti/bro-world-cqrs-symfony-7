<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name:'app:notification:consume')]
final class ConsumeCommand extends Command
{
    public function __construct(private readonly Worker $worker, private readonly WorkerTelemetry $telemetry)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $until = hrtime(true)+300_000_000_000;
        $nextObservation = 0;
        $handled = 0;
        $stop = false;
        $state = 'stopped';
        if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM, static function () use (&$stop): void { $stop = true; });
            pcntl_signal(SIGINT, static function () use (&$stop): void { $stop = true; });
        }
        try {
            while (!$stop && hrtime(true)<$until) {
                if ($state === 'stopped' || time() >= $nextObservation) {
                    $this->telemetry->observe($state === 'stopped' ? 'busy' : $state,$handled);
                    if ($state === 'stopped') { $state = 'busy'; }
                    $handled = 0;
                    $nextObservation = time()+10;
                }
                if ($this->worker->once()) {
                    ++$handled;
                    if ($state !== 'busy') {
                        $this->telemetry->observe('busy',$handled);
                        $handled = 0;
                        $state = 'busy';
                        $nextObservation = time()+10;
                    }
                } else {
                    if ($state !== 'idle') {
                        $this->telemetry->observe('idle',$handled);
                        $state = 'idle';
                        $handled = 0;
                        $nextObservation = time()+10;
                    }
                    usleep(500000);
                }
            }
        } catch (\Throwable $error) {
            $this->telemetry->observe('stopped',$handled,true);
            $handled = 0;
            throw $error;
        } finally {
            $this->telemetry->observe('stopped',$handled);
        }
        return self::SUCCESS;
    }
}
