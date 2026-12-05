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
        if(getenv('MARKETING_NEWSLETTER_SIGNUP_ENABLED')!=='1')return new JsonResponse(['error'=>'Newsletter registration is not enabled'],503,$headers);
        try{
            if(strlen($request->getContent())>2048)throw new \InvalidArgumentException();
            $this->repository->subscribe($request->toArray());
            return new JsonResponse(['accepted'=>true],202,$headers);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid newsletter request or missing consent'],400,$headers);}
    }
    #[Route('/marketing/public/newsletter/unsubscribe',methods:['POST'])]
    public function unsubscribe(Request $request):JsonResponse{
        // Intentionally unavailable until a signed, expiring unsubscribe link is implemented.
        return new JsonResponse(['error'=>'Newsletter delivery is not enabled'],503,['Cache-Control'=>'no-store']);
    }
    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    #[Route('/marketing/admin/newsletter/summary',methods:['GET'])]
    public function summary():JsonResponse{return new JsonResponse($this->repository->summary(),200,['Cache-Control'=>'private, no-store']);}
}
