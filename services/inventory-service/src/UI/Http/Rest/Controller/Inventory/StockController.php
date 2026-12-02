<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Inventory;
use App\Inventory\Application\Command\StockCommand;
use App\Inventory\Application\Query\GetStockQuery;
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Application\Query\QueryBusInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
#[Route('/inventory/products/{id}')]
final class StockController
{
    public function __construct(private readonly CommandBusInterface $commands,private readonly QueryBusInterface $queries) {}
    #[Route('',methods:['GET'])]
    public function get(string $id): JsonResponse { return new JsonResponse($this->queries->ask(new GetStockQuery(Uuid::fromString($id)->toString()))); }
    #[Route('/receive',methods:['POST'])]
    public function receive(string $id,Request $request): JsonResponse { return $this->dispatch($id,'receive',$this->quantity($request)); }
    #[Route('/reservations/{reservationId}',methods:['PUT'])]
    public function reserve(string $id,string $reservationId,Request $request): JsonResponse { return $this->dispatch($id,'reserve',$this->quantity($request),$reservationId); }
    #[Route('/reservations/{reservationId}/release',methods:['POST'])]
    public function release(string $id,string $reservationId): JsonResponse { return $this->dispatch($id,'release',null,$reservationId); }
    #[Route('/reservations/{reservationId}/confirm',methods:['POST'])]
    public function confirm(string $id,string $reservationId): JsonResponse { return $this->dispatch($id,'confirm',null,$reservationId); }
    #[Route('/reservations/{reservationId}/reverse',methods:['POST'])]
    public function reverse(string $id,string $reservationId): JsonResponse { return $this->dispatch($id,'reverse',null,$reservationId); }
    private function quantity(Request $request): int { $q=$request->toArray()['quantity']??null; if(!is_int($q)){throw new \InvalidArgumentException('quantity must be integer');} return $q; }
    private function dispatch(string $id,string $action,?int $quantity=null,?string $reservationId=null): JsonResponse
    {
        $this->commands->handle(new StockCommand(Uuid::fromString($id)->toString(),$action,$quantity,$reservationId===null?null:Uuid::fromString($reservationId)->toString()));
        return new JsonResponse(null,204);
    }
}
