<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Blog\Application\ContentAssistant;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use BroWorld\Core\Security\TokenUser;
final readonly class ContentAssistantController
{
    public function __construct(private ContentAssistant $assistant,private CacheItemPoolInterface $cache) {}
    #[Route('/blog/admin/content-assistant',methods:['POST'])]
    public function suggest(Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        $headers=['Cache-Control'=>'no-store'];
        if (strlen($request->getContent())>40000) return new JsonResponse(['error'=>'Request too large'],413,$headers);
        $key='cms_ai_'.hash('sha256',$user->subject.'|'.gmdate('YmdH'));
        $item=$this->cache->getItem($key);
        $count=(int)$item->get();
        if ($count>=10) return new JsonResponse(['error'=>'Hourly assistant limit reached'],429,$headers);
        $this->cache->save($item->set($count+1)->expiresAfter(3600));
        try { return new JsonResponse($this->assistant->suggest($request->toArray()),200,$headers); }
        catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return new JsonResponse(['error'=>'Invalid assistant request'],400,$headers); }
        catch (\RuntimeException|\JsonException $e) { return new JsonResponse(['error'=>'AI assistant unavailable or disabled'],503,$headers); }
    }
}
