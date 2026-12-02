<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Payment\Application\SandboxCheckoutLab;
use App\Payment\Application\SandboxRefunds;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/payments/sandbox')]
final readonly class SandboxCheckoutController
{
    public function __construct(private SandboxCheckoutLab $lab, private SandboxRefunds $refunds) {}
    #[Route('/config', methods:['GET'])]
    public function config(): JsonResponse { return new JsonResponse($this->lab->config(),200,['Cache-Control'=>'no-store']); }
    #[Route('/history', methods:['GET'])]
    public function history(#[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->run(fn()=>$this->lab->history($this->owner($user)));
    }
    #[Route('/start', methods:['POST'])]
    public function start(Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->run(function()use($request,$user){
            $d=$request->toArray();
            return $this->lab->start($this->owner($user),(string)($d['provider']??''),(string)($d['attempt']??''),(string)($d['scenario']??'approve'));
        });
    }
    #[Route('/status', methods:['POST'])]
    public function status(Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->run(function()use($request,$user){
            $d=$request->toArray();
            return $this->lab->status($this->owner($user),(string)($d['provider']??''),(string)($d['attempt']??''),(string)($d['reference']??''));
        });
    }
    #[Route('/manual-operation', methods:['POST'])]
    public function manualOperation(Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->run(function()use($request,$user){
            $d=$request->toArray();
            if (!is_string($d['attempt']??null)||!is_string($d['action']??null)) throw new \InvalidArgumentException();
            return $this->lab->manualOperation($this->owner($user),$d['attempt'],$d['action']);
        });
    }
    #[Route('/refresh', methods:['POST'])]
    public function refresh(Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->run(function()use($request,$user){
            $d=$request->toArray();
            if (!is_string($d['attempt']??null)) throw new \InvalidArgumentException();
            return $this->lab->refreshOwned($this->owner($user),$d['attempt']);
        });
    }
    #[Route('/refund', methods:['POST'])]
    public function refund(Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->run(function()use($request,$user){
            $d=$request->toArray();
            if (!is_string($d['attempt']??null)||!is_string($d['operation']??null)||!is_int($d['cents']??null)) throw new \InvalidArgumentException();
            return $this->refunds->refund($this->owner($user),$d['attempt'],$d['operation'],$d['cents']);
        });
    }
    #[Route('/refund-history', methods:['GET'])]
    public function refundHistory(#[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->run(fn()=>$this->refunds->history($this->owner($user)));
    }
    private function owner(TokenUser $user): string {return hash('sha256',$user->issuer."\n".$user->subject);}
    private function run(callable $fn): JsonResponse
    {
        try{return new JsonResponse($fn(),200,['Cache-Control'=>'no-store']);}
        catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'payment.lab.invalid'],400);}
        catch(\DomainException){return new JsonResponse(['error'=>'payment.lab.disabled'],409);}
        catch(\Throwable){return new JsonResponse(['error'=>'payment.lab.unavailable'],503);}
    }
}
