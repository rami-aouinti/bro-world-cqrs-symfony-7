<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Integration\Application\Saas\{OrganizationOnboarding,Plan};
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final readonly class SaasRegistrationController
{
    public function __construct(private OrganizationOnboarding $onboarding,private bool $enabled=false) {}

    #[Route('/integration/saas/customer/organizations',methods:['POST'])]
    public function register(Request $request,#[CurrentUser] TokenUser $user): JsonResponse
    {
        if (!$this->enabled) {
            throw new NotFoundHttpException();
        }
        $headers=['Cache-Control'=>'private, no-store'];
        if ($request->getContentTypeFormat()!=='json' || strlen($request->getContent())>4096) {
            return new JsonResponse(['error'=>'Invalid registration request.'],400,$headers);
        }
        try {
            $body=json_decode($request->getContent(),true,8,JSON_THROW_ON_ERROR);
            if (!is_array($body) || array_diff(array_keys($body),['name','slug','plan'])
                || !is_string($body['name']??null) || !is_string($body['slug']??null) || !is_string($body['plan']??null)
                || ($plan=Plan::tryFrom($body['plan']))===null) {
                throw new \InvalidArgumentException('Invalid registration.');
            }
            $id=$this->onboarding->register($body['name'],$body['slug'],$user->issuer,$user->subject,$plan);
        } catch (\JsonException|\InvalidArgumentException) {
            return new JsonResponse(['error'=>'Invalid organization details.'],400,$headers);
        } catch (UniqueConstraintViolationException) {
            return new JsonResponse(['error'=>'Organization registration conflicts with an existing record.'],409,$headers);
        }
        return new JsonResponse(['id'=>$id,'status'=>'pending'],201,$headers);
    }
}
