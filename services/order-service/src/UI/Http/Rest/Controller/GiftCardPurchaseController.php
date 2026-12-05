<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;

use App\Commerce\GiftCardPurchase;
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
    public function __construct(private GiftCardPurchase $purchases) {}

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

    private function owner(TokenUser $user): string
    {
        return hash('sha256',$user->issuer."\n".$user->subject);
    }
}
