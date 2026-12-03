<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Infrastructure\Export\CatalogExportJobs;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};
#[IsGranted('ROLE_PLATFORM_ADMIN')]
#[Route('/catalog/exports')]
final readonly class CatalogExportController
{
 private const HEADERS=['Cache-Control'=>'private, no-store'];
 public function __construct(private CatalogExportJobs $jobs){}
 private function owner(TokenUser $user):string{return hash('sha256',$user->issuer."\n".$user->subject);}
 #[Route('',methods:['POST'])]
 public function create(Request $request,#[CurrentUser] TokenUser $user):JsonResponse{
  try{$id=$this->jobs->create($this->owner($user),$request->toArray());return new JsonResponse(['id'=>$id,'status'=>'pending'],202,self::HEADERS);}
  catch(\InvalidArgumentException|\JsonException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid export criteria'],400,self::HEADERS);}
  catch(\DomainException){return new JsonResponse(['error'=>'Export quota reached'],429,self::HEADERS);}
 }
 #[Route('',methods:['GET'])]
 public function list(#[CurrentUser] TokenUser $user):JsonResponse{return new JsonResponse(['items'=>$this->jobs->list($this->owner($user))],200,self::HEADERS);}
 #[Route('/{id}',requirements:['id'=>'[a-fA-F0-9-]{36}'],methods:['GET'])]
 public function status(string $id,#[CurrentUser] TokenUser $user):JsonResponse{
  $job=$this->jobs->status($id,$this->owner($user));return new JsonResponse($job?:['error'=>'Export not found'],$job?200:404,self::HEADERS);
 }
 #[Route('/{id}/download',requirements:['id'=>'[a-fA-F0-9-]{36}'],methods:['GET'])]
 public function download(string $id,#[CurrentUser] TokenUser $user):Response{
  try{$bytes=$this->jobs->download($id,$this->owner($user));}
  catch(\RuntimeException){return new JsonResponse(['error'=>'Export storage temporarily unavailable'],503,self::HEADERS);}
  if(!is_string($bytes))return new JsonResponse(['error'=>'Export unavailable'],404,self::HEADERS);
  return new Response($bytes,200,self::HEADERS+['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','Content-Disposition'=>'attachment; filename="catalog-'.$id.'.xlsx"','X-Content-Type-Options'=>'nosniff']);
 }
}
