<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Application\Query\QueryBusInterface;
use App\Recommendation\Application\{RecordProbe,GetProbe};
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final readonly class ServiceController {
 public function __construct(private CommandBusInterface $commands,private QueryBusInterface $queries){}
 #[Route('/recommendation/admin/probes/{id}',requirements:['id'=>'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'],methods:['PUT'])]
 public function record(string $id):JsonResponse{$this->commands->handle(new RecordProbe(strtolower($id)));return new JsonResponse($this->queries->ask(new GetProbe(strtolower($id))),200);}
 #[Route('/recommendation/admin/probes/{id}',requirements:['id'=>'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'],methods:['GET'])]
 public function read(string $id):JsonResponse{$row=$this->queries->ask(new GetProbe(strtolower($id)));return new JsonResponse($row??['error'=>'Not found'],$row?200:404);}
}
