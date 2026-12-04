<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Procurement\Application\ReceiveGoods;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class ReceiptController
{
    public function __construct(private ReceiveGoods $receipts) {}
    #[Route('/procurement/admin/purchase-orders/{id}/receipts/{receipt}',methods:['PUT'])]
    public function receive(string $id,string $receipt,Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        try {
            $data=$request->toArray();
            if (!is_array($data['lines']??null)) throw new \InvalidArgumentException('Receipt lines required');
            return new JsonResponse($this->receipts->receive($id,$receipt,$data['lines'],$user->subject),200,['Cache-Control'=>'no-store']);
        } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException) {
            return new JsonResponse(['error'=>'Invalid receipt'],400);
        } catch (\DomainException|\Doctrine\DBAL\Exception\UniqueConstraintViolationException) {
            return new JsonResponse(['error'=>'Receipt or purchase order conflict'],409);
        }
    }
}
