<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;

use App\Marketing\Application\{ChangeRecord,ReadRecords};
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Application\Query\QueryBusInterface;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class BusinessController
{
    public function __construct(private CommandBusInterface $commands,private QueryBusInterface $queries) {}

    #[Route('/marketing/admin/campaigns',methods:['GET'])]
    public function list(Request $request): JsonResponse
    {
        return $this->response(fn()=>$this->queries->ask(new ReadRecords(page:$request->query->getInt('page',1))));
    }
    #[Route('/marketing/admin/campaigns/{id}',methods:['GET'])]
    public function get(string $id): JsonResponse
    {
        return $this->response(fn()=>$this->queries->ask(new ReadRecords($id)));
    }
    #[Route('/marketing/admin/campaigns/{id}',methods:['PUT'])]
    public function create(string $id,Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->response(function() use ($id,$request,$user) {
            $this->commands->handle(new ChangeRecord($id,$user->subject,$request->toArray()));
            return $this->queries->ask(new ReadRecords($id));
        });
    }
    #[Route('/marketing/admin/campaigns/{id}',methods:['PATCH'])]
    public function edit(string $id,Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->response(function() use ($id,$request,$user) {
            $data=$request->toArray();
            if (!is_int($data['version']??null)||!is_array($data['data']??null)) throw new \InvalidArgumentException('Version and campaign data required');
            $this->commands->handle(new ChangeRecord($id,$user->subject,$data['data'],$data['version']));
            return $this->queries->ask(new ReadRecords($id));
        });
    }
    #[Route('/marketing/admin/campaigns/{id}/status',methods:['PATCH'])]
    public function transition(string $id,Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->response(function() use ($id,$request,$user) {
            $data=$request->toArray();
            if (!is_int($data['version']??null)||!is_string($data['status']??null)) throw new \InvalidArgumentException('Version and status required');
            $this->commands->handle(new ChangeRecord($id,$user->subject,[],$data['version'],$data['status']));
            return $this->queries->ask(new ReadRecords($id));
        });
    }

    private function response(callable $fn): JsonResponse
    {
        try {
            $data=$fn();
            return new JsonResponse($data??['error'=>'Not found'],$data===null?404:200,['Cache-Control'=>'no-store']);
        } catch (\InvalidArgumentException | \Symfony\Component\HttpFoundation\Exception\JsonException $e) {
            return new JsonResponse(['error'=>$e->getMessage()],400);
        } catch (\DomainException | UniqueConstraintViolationException $e) {
            return new JsonResponse(['error'=>'Record or version conflict'],409);
        } catch (\Symfony\Component\Messenger\Exception\HandlerFailedException $e) {
            $cause=$e->getPrevious();
            if ($cause instanceof \InvalidArgumentException) return new JsonResponse(['error'=>$cause->getMessage()],400);
            if ($cause instanceof \DomainException || $cause instanceof UniqueConstraintViolationException) return new JsonResponse(['error'=>'Record or version conflict'],409);
            throw $e;
        }
    }
}
