<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Application\Query\QueryBusInterface;
use App\Homepage\Application\{ReadHomepage,ReadDraft,SaveLayout,PublishLayout};
use App\Homepage\Domain\Layout;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class HomepageController {
 public function __construct(private CommandBusInterface $commands,private QueryBusInterface $queries){}
 #[Route('/homepage/public',methods:['GET'])]
 public function home():JsonResponse{return new JsonResponse($this->queries->ask(new ReadHomepage()),200,['Cache-Control'=>'no-store']);}
 #[Route('/homepage/admin/layout',methods:['GET'])]
 public function draft():JsonResponse{return new JsonResponse($this->queries->ask(new ReadDraft()),200,['Cache-Control'=>'no-store']);}
 #[Route('/homepage/admin/layout',methods:['PUT'])]
 public function save(Request $request):JsonResponse{
  try{$data=$request->toArray();if(!is_int($data['version']??null)||$data['version']<0)throw new \InvalidArgumentException('Version required');$layout=Layout::validate($data);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
  $this->commands->handle(new SaveLayout($data['version'],$layout));return $this->draft();
 }
 #[Route('/homepage/admin/publish',methods:['POST'])]
 public function publish(Request $request):JsonResponse{
  try{$data=$request->toArray();}catch(\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid JSON'],400);}
  if(!is_int($data['version']??null)||$data['version']<0)return new JsonResponse(['error'=>'Version required'],400);
  $this->commands->handle(new PublishLayout($data['version']));return $this->draft();
 }
}
