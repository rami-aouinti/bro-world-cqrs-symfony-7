<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Infrastructure\ReadModel\ProductReplayService;
use App\Catalog\Domain\Exception\ProductStateConflict;
use BroWorld\Core\Security\TokenUser;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class LifecycleController {
 public function __construct(private ProductRepositoryInterface $products,private ProductReplayService $replay){}
 #[Route('/catalog/lifecycle/{id}',methods:['GET'])]
 public function history(string $id):JsonResponse{
  $history=$this->replay->history(Uuid::fromString($id)->toString());
  return new JsonResponse($history);
 }
 #[Route('/catalog/lifecycle/bulk',methods:['POST'],priority:20)]
 public function bulk(Request $r,#[CurrentUser] TokenUser $user):JsonResponse{
  $data=$r->toArray();$items=$data['items']??null;$action=$data['action']??null;$reason=$data['reason']??null;
  if(!is_array($items)||!array_is_list($items)||count($items)<1||count($items)>50||!in_array($action,['publish','archive','suspend'],true)||!is_string($reason)||trim($reason)===''||strlen($reason)>500)return new JsonResponse(['error'=>'Invalid bulk request'],400);
  $seen=[];
  foreach($items as $item){
   if(!is_array($item)||!is_string($item['id']??null)||!Uuid::isValid($item['id'])||!is_int($item['version']??null)||$item['version']<0||isset($seen[strtolower($item['id'])]))return new JsonResponse(['error'=>'Invalid or duplicate product/version'],400);
   $seen[strtolower($item['id'])]=true;
  }
  $results=[];$actor=hash('sha256',$user->issuer."\n".$user->subject);
  foreach($items as $item){
   $id=Uuid::fromString($item['id'])->toString();
   try{
    $product=$this->products->get($id);
    if($product->getPlayhead()!==$item['version']){$results[]=['id'=>$id,'status'=>409,'error'=>'Product changed; refresh'];continue;}
    $product->transition($action,$actor,$reason);$this->products->store($product);
    $results[]=['id'=>$id,'status'=>200];
   }catch(ProductStateConflict|\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e){$results[]=['id'=>$id,'status'=>409,'error'=>'Product state conflict; refresh'];}
   catch(\App\Shared\Domain\Exception\NotFoundException){$results[]=['id'=>$id,'status'=>404,'error'=>'Product not found'];}
   catch(\InvalidArgumentException){$results[]=['id'=>$id,'status'=>422,'error'=>'Invalid transition'];}
  }
  return new JsonResponse(['items'=>$results],200,['Cache-Control'=>'private, no-store']);
 }
 #[Route('/catalog/lifecycle/{id}',methods:['POST'])]
 public function transition(string $id,Request $r,#[CurrentUser] TokenUser $user):JsonResponse{
  $data=$r->toArray();$action=$data['action']??null;$reason=$data['reason']??null;$version=$data['version']??null;
  if(!is_string($action)||!is_string($reason)||!is_int($version))throw new \InvalidArgumentException('Action, reason and expected version required');
  $product=$this->products->get(Uuid::fromString($id)->toString());
  if($product->getPlayhead()!==$version)return new JsonResponse(['error'=>'Product changed; refresh'],409);
  try{$product->transition($action,hash('sha256',$user->issuer."\n".$user->subject),$reason);$this->products->store($product);}
  catch(ProductStateConflict $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
  catch(\Doctrine\DBAL\Exception\UniqueConstraintViolationException){return new JsonResponse(['error'=>'Concurrent product change; refresh'],409);}
  return new JsonResponse($product->snapshotState());
 }
}
