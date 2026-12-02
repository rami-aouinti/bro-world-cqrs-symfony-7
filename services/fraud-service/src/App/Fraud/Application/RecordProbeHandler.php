<?php
declare(strict_types=1);
namespace App\Fraud\Application;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Fraud\Infrastructure\ProbeRepository;
use App\Fraud\Domain\Probe;
final readonly class RecordProbeHandler implements CommandHandlerInterface {
 public function __construct(private ProbeRepository $repository){}
 public function __invoke(RecordProbe $command):void{$this->repository->save(Probe::record($command->id));}
}
