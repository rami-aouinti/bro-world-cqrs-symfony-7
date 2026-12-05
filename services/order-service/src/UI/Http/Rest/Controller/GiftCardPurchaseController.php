<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;

use App\Commerce\GiftCardPurchase;
use App\Commerce\DigitalPaymentOrchestrator;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('ROLE_USER')]
#[Route('/orders/gift-card-purchases')]
final readonly class GiftCardPurchaseController
{
    private const HEADERS = ['Cache-Control'=>'private, no-store'];
    public function __construct(private GiftCardPurchase $purchases, private DigitalPaymentOrchestrator $payments) {}

    #[Route('', methods:['GET'])]
    public function wallet(#[CurrentUser] TokenUser $user): JsonResponse
    {
        try {
            return new JsonResponse($this->purchases->wallet($this->owner($user)),200,self::HEADERS);
        } catch (\Doctrine\DBAL\Exception) {
            return new JsonResponse(['error'=>'Gift card wallet unavailable'],503,self::HEADERS);
        }
    }

    #[Route('/availability', methods:['GET'], priority:20)]
    public function availability(): JsonResponse
    {
        $providers=$this->payments->providers();
        return new JsonResponse(['enabled'=>$providers!==[],'providers'=>$providers],200,self::HEADERS);
    }

    #[Route('/{id}', methods:['PUT'])]
    public function create(string $id, Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        if (getenv('GIFT_CARD_PURCHASE_ENABLED') !== '1') {
            return new JsonResponse(['error'=>'Gift card purchases are not available yet.'],503,self::HEADERS);
        }
        try {
            return new JsonResponse($this->purchases->create($id,$this->owner($user),$request->toArray()),200,self::HEADERS);
        } catch (JsonException|\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invalid gift card configuration'],400,self::HEADERS);
        } catch (\DomainException) {
            return new JsonResponse(['error'=>'Purchase ID conflict'],409,self::HEADERS);
        } catch (\Doctrine\DBAL\Exception) {
            return new JsonResponse(['error'=>'Purchase storage unavailable'],503,self::HEADERS);
        }
    }

    #[Route('/{id}', methods:['GET'])]
    public function read(string $id, #[CurrentUser] TokenUser $user): JsonResponse
    {
        try {
            $row=$this->purchases->read($id,$this->owner($user));
            return $row ? new JsonResponse($row,200,self::HEADERS) : new JsonResponse(['error'=>'Purchase not found'],404,self::HEADERS);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invalid purchase ID'],400,self::HEADERS);
        } catch (\Doctrine\DBAL\Exception) {
            return new JsonResponse(['error'=>'Purchase storage unavailable'],503,self::HEADERS);
        }
    }

    #[Route('/{id}/payment/start', methods:['POST'])]
    public function start(string $id, Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->paymentResponse(function()use($id,$request,$user):array {
            $body=$request->getContent()===''?[]:$request->toArray();
            $provider=$body['provider']??null;
            if($provider!==null&&!is_string($provider))throw new \InvalidArgumentException('Invalid provider');
            return $this->payments->start($id,$this->owner($user),$provider);
        });
    }

    #[Route('/{id}/payment/refresh', methods:['POST'])]
    public function refresh(string $id, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->paymentResponse(fn()=>$this->payments->refresh($id,$this->owner($user)));
    }

    private function paymentResponse(callable $action): JsonResponse
    {
        try {
            return new JsonResponse($action(),200,self::HEADERS);
        } catch (JsonException|\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invalid purchase or provider'],400,self::HEADERS);
        } catch (\OutOfBoundsException) {
            return new JsonResponse(['error'=>'Purchase not found'],404,self::HEADERS);
        } catch (\DomainException) {
            return new JsonResponse(['error'=>'Payment unavailable or conflicting'],409,self::HEADERS);
        } catch (\RuntimeException|\Doctrine\DBAL\Exception|\JsonException) {
            return new JsonResponse(['error'=>'Payment temporarily unavailable; retry the same purchase'],503,self::HEADERS);
        }
    }

    private function owner(TokenUser $user): string
    {
        return hash('sha256',$user->issuer."\n".$user->subject);
    }
}
