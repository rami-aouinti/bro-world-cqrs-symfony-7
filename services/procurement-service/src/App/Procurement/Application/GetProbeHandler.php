<?php
declare(strict_types=1);
namespace App\Procurement\Application;
use App\Shared\Application\Query\QueryHandlerInterface;
use App\Procurement\Infrastructure\ProbeRepository;
final readonly class GetProbeHandler implements QueryHandlerInterface {
 public function __construct(private ProbeRepository $repository){}
 public function __invoke(GetProbe $query):?array{return $this->repository->find($query->id);}
}
