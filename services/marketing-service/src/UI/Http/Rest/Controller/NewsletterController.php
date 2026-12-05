<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Marketing\Infrastructure\NewsletterRepository;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class NewsletterController
{
    public function __construct(private NewsletterRepository $repository){}
    #[Route('/marketing/public/newsletter/subscribe',methods:['POST'])]
    public function subscribe(Request $request):JsonResponse{
        $headers=['Cache-Control'=>'no-store'];
        if(!$this->enabled())return new JsonResponse(['error'=>'Newsletter registration is not enabled'],503,$headers);
        try{
            if(strlen($request->getContent())>2048)throw new \InvalidArgumentException();
            $this->repository->subscribe($request->toArray());
            return new JsonResponse(['accepted'=>true],202,$headers);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid newsletter request or missing consent'],400,$headers);}
    }
    private function enabled():bool{return getenv('MARKETING_NEWSLETTER_SIGNUP_ENABLED')==='1'&&strlen((string)getenv('MARKETING_NEWSLETTER_TOKEN_SECRET'))>=32;}
    #[Route('/marketing/public/newsletter/status',methods:['GET'])]
    public function status():JsonResponse{return new JsonResponse(['enabled'=>$this->enabled()],200,['Cache-Control'=>'no-store']);}
    #[Route('/marketing/public/newsletter/confirm',methods:['POST'])]
    public function confirm(Request $request):JsonResponse{return $this->apply($request,'confirm');}
    #[Route('/marketing/public/newsletter/unsubscribe',methods:['POST'])]
    public function unsubscribe(Request $request):JsonResponse{return $this->apply($request,'unsubscribe');}
    private function apply(Request $request,string $purpose):JsonResponse{
        $headers=['Cache-Control'=>'no-store'];
        try{
            if(strlen($request->getContent())>512)throw new \InvalidArgumentException();
            $token=$request->toArray()['token']??null;if(!is_string($token))throw new \InvalidArgumentException();
            $this->repository->applyToken($token,$purpose,(string)getenv('MARKETING_NEWSLETTER_TOKEN_SECRET'));
            return new JsonResponse(['accepted'=>true],200,$headers);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid or expired newsletter link'],400,$headers);}
    }
    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    #[Route('/marketing/admin/newsletter/subscribers',methods:['GET'])]
    public function subscribers(Request $r):JsonResponse{
        $headers=['Cache-Control'=>'private, no-store'];
        try{return new JsonResponse($this->repository->page($r->query->getInt('page',1),(string)$r->query->get('status','')),200,$headers);}
        catch(\InvalidArgumentException){return new JsonResponse(['error'=>'Invalid subscriber filter'],400,$headers);}
    }
    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    #[Route('/marketing/admin/newsletter/summary',methods:['GET'])]
    public function summary():JsonResponse{return new JsonResponse($this->repository->summary(),200,['Cache-Control'=>'private, no-store']);}
}
