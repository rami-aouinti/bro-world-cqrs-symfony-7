<?php
declare(strict_types=1);
namespace App\Marketing\Application;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Marketing\Infrastructure\ProbeRepository;
use App\Marketing\Domain\Probe;
final readonly class RecordProbeHandler implements CommandHandlerInterface {
 public function __construct(private ProbeRepository $repository){}
 public function __invoke(RecordProbe $command):void{$this->repository->save(Probe::record($command->id));}
}
