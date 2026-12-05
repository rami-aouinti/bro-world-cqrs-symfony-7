<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Marketing\Infrastructure\NewsletterClickTracking;
use Symfony\Component\HttpFoundation\{Response,RedirectResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class NewsletterClickController{
 public function __construct(private NewsletterClickTracking $tracking){}
 #[Route('/marketing/public/newsletter/click/{id}',methods:['GET'],requirements:['id'=>'[a-f0-9]{64}'])]
 public function click(string $id,Request $request):Response{
  $headers=['Cache-Control'=>'no-store, private','Referrer-Policy'=>'no-referrer','X-Robots-Tag'=>'noindex, nofollow'];
  if(!$request->isMethod('GET'))return new Response('',405,$headers+['Allow'=>'GET']);
  $url=$this->tracking->destination($id);
  return $url===null?new Response('Link unavailable',404,$headers):new RedirectResponse($url,302,$headers);
 }
}
