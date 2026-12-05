<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Blog\Application\CmsMediaLibrary;
use Symfony\Component\HttpFoundation\{JsonResponse,Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final readonly class CmsMediaController {
 public function __construct(private CmsMediaLibrary $media){}
 #[Route('/blog/admin/media',methods:['GET'])]
 public function list(Request $request):JsonResponse {
  return new JsonResponse($this->media->list(mb_substr(trim($request->query->getString('q')),0,120),mb_substr(trim($request->query->getString('folder')),0,120),$request->query->getInt('page',1)),200,['Cache-Control'=>'no-store']);
 }
 #[Route('/blog/admin/media',methods:['POST'])]
 public function upload(Request $request):JsonResponse {
  if(strlen($request->getContent())>1100000)return new JsonResponse(['error'=>'Image too large'],413);
  try{return new JsonResponse($this->media->upload($request->toArray()),201,['Cache-Control'=>'no-store']);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>'Invalid media input'],400);}
  catch(\RuntimeException){return new JsonResponse(['error'=>'Media storage unavailable'],503);}
 }
 #[Route('/blog/public/media/{id}',requirements:['id'=>'[0-9a-fA-F-]{36}'],methods:['GET','HEAD'])]
 public function publicMedia(string $id,Request $request):Response {
  try{$item=$this->media->read($id);}catch(\RuntimeException){return new Response('',503);}
  if(!$item)return new Response('',404);
  $response=new Response($item['data'],200,['Content-Type'=>$item['mime'],'X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox",'Content-Disposition'=>'inline']);
  $response->setPublic()->setMaxAge(86400)->setEtag(hash('sha256',$item['data']));$response->isNotModified($request);return $response;
 }
}
