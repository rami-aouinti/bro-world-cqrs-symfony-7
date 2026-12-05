<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Media\ManageMedia;
use Symfony\Component\HttpFoundation\{JsonResponse,Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final readonly class MediaController {
 public function __construct(private ManageMedia $media,private \App\Catalog\Application\Media\ProcessMedia $processing,private \App\Catalog\Application\Media\BannerMedia $banners){}
 #[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/catalog/media/banners',methods:['POST'],priority:30)]
 public function uploadBanner(Request $r):JsonResponse{return new JsonResponse($this->banners->upload($r->toArray()),201,['Cache-Control'=>'private, no-store']);}
 #[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/catalog/media/banners',methods:['GET'],priority:30)]
 public function listBanners(Request $r):JsonResponse{return new JsonResponse($this->banners->list($r->query->getInt('page',1),$r->query->getInt('limit',24)),200,['Cache-Control'=>'private, no-store']);}
 #[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/catalog/media/shared-usage/{id}',requirements:['id'=>'[a-fA-F0-9-]{36}'],methods:['GET'],priority:30)]
 public function sharedUsage(string $id):JsonResponse{return new JsonResponse($this->media->sharedUsage($id),200,['Cache-Control'=>'private, no-store']);}
 #[Route('/catalog/media/stats',methods:['GET'],priority:20)]
 public function stats():JsonResponse{return new JsonResponse($this->processing->statistics());}
 #[Route('/catalog/media/{product}',methods:['GET'])]
 public function list(string $product):JsonResponse{return new JsonResponse(['items'=>$this->media->list($product)]);}
 #[Route('/catalog/media/{product}',methods:['POST'])]
 public function upload(string $product,Request $r):JsonResponse{return new JsonResponse(['items'=>$this->media->upload($product,$r->toArray())],201);}
 #[Route('/catalog/media/{product}/{id}',methods:['PUT'])]
 public function update(string $product,string $id,Request $r):JsonResponse{return new JsonResponse(['items'=>$this->media->update($product,$id,$r->toArray())]);}
 #[Route('/catalog/media/{product}/{id}',methods:['DELETE'])]
 public function delete(string $product,string $id):JsonResponse{$this->media->remove($product,$id);return new JsonResponse(null,204);}
 #[Route('/catalog/public/media/{id}',methods:['GET'])]
 public function publicFile(string $id,Request $r):Response{return $this->response($this->media->file($id,null,$r->query->get('size'))??$this->banners->file($id));}
 #[Route('/catalog/media/{product}/{id}/retry',methods:['POST'])]
 public function retry(string $product,string $id):JsonResponse{$this->processing->retry($product,$id);return new JsonResponse(null,204);}
 #[Route('/catalog/media/{product}/{id}/file',methods:['GET'])]
 public function preview(string $product,string $id,Request $r):Response{return $this->response($this->media->file($id,$product,$r->query->get('size')));}
 private function response(?array $file):Response{
  if(!$file)return new JsonResponse(['error'=>'Media not found'],404);
  return new Response($file['data'],200,['Content-Type'=>$file['mime'],'X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox",'Cache-Control'=>'no-store','Content-Disposition'=>'inline']);
 }
}
