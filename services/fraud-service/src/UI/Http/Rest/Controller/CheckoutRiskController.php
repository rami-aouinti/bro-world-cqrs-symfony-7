<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Fraud\Application\CheckoutAssessment;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;

final readonly class CheckoutRiskController
{
    public function __construct(private CheckoutAssessment $assessments) {}
    #[Route('/fraud/internal/checkout/{id}',methods:['PUT'])]
    public function assess(string $id,Request $request): JsonResponse
    {
        $secret=getenv('COMMERCE_INTERNAL_SECRET');
        if (!$secret || !hash_equals($secret,$request->headers->get('X-Commerce-Secret',''))) return new JsonResponse(['error'=>'Forbidden'],403);
        try {
            $data=$request->toArray();
            if (!is_int($data['cents']??null)||!is_string($data['currency']??null)) throw new \InvalidArgumentException('Invalid request');
            return new JsonResponse($this->assessments->assess($id,$data['cents'],$data['currency']),200,['Cache-Control'=>'no-store']);
        } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException) {
            return new JsonResponse(['error'=>'Invalid assessment request'],400);
        } catch (\DomainException) {
            return new JsonResponse(['error'=>'Assessment conflict'],409);
        } catch (\Doctrine\DBAL\Exception) {
            return new JsonResponse(['error'=>'Assessment unavailable'],503);
        }
    }
}
