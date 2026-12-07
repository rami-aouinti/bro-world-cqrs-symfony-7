<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Notification\Domain\SmsPurpose;
use App\Notification\Infrastructure\SmsConsentRepository;
use App\Notification\Infrastructure\SmsIdentityKey;
use Doctrine\DBAL\Exception;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class SmsConsentController
{
    public function __construct(private SmsConsentRepository $repository, private SmsIdentityKey $identity, private Security $security)
    {
    }

    // POST lookup keeps phone numbers out of URL/access-log query strings.
    #[Route('/notifications/operations/sms/consents/lookup', methods: ['POST'])]
    public function lookup(Request $request): JsonResponse
    {
        return $this->handle($request, false);
    }

    // Revocation only. Grants require a separate verified evidence workflow.
    #[Route('/notifications/operations/sms/consents/revoke', methods: ['POST'])]
    public function revoke(Request $request): JsonResponse
    {
        return $this->handle($request, true);
    }

    private function handle(Request $request, bool $revoke): JsonResponse
    {
        $headers = ['Cache-Control'=>'private, no-store'];
        try {
            if (strlen($request->getContent()) > 2048) {
                throw new \InvalidArgumentException('Invalid consent request');
            }
            $data = $request->toArray();
            $number = $data['recipient'] ?? null;
            if (!is_string($number)) {
                throw new \InvalidArgumentException('Invalid consent request');
            }
            $key = $this->identity->recipient($number);
            if ($revoke) {
                $purpose = is_string($data['purpose'] ?? null) ? SmsPurpose::tryFrom($data['purpose']) : null;
                if ($purpose === null || array_key_exists('granted', $data)) {
                    throw new \InvalidArgumentException('Invalid revocation');
                }
                $actor = $this->security->getUser()?->getUserIdentifier();
                if ($actor === null) {
                    return new JsonResponse(['error'=>'Forbidden'],403,$headers);
                }
                $this->repository->record($key,$purpose,false,$this->identity->actor($actor));
                return new JsonResponse(['revoked'=>true,'purpose'=>$purpose->value],200,$headers);
            }
            $page = $data['page'] ?? 1;
            if (!is_int($page) || $page<1 || $page>1000) {
                throw new \InvalidArgumentException('Invalid consent history page');
            }
            return new JsonResponse(['consents'=>$this->repository->overview($key),'history'=>$this->repository->history($key,$page)],200,$headers);
        } catch (\InvalidArgumentException|JsonException) {
            return new JsonResponse(['error'=>'Invalid consent request'],400,$headers);
        } catch (Exception|\LogicException) {
            return new JsonResponse(['error'=>'SMS consent unavailable'],503,$headers);
        }
    }
}
