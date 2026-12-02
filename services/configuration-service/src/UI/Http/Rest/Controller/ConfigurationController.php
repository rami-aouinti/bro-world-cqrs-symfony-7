<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Configuration\Application\{ChangeShopConfiguration, ChangeShopConfigurationHandler, ConfigurationChangeInput, GetShopConfiguration, GetShopConfigurationHandler};
use App\Configuration\Domain\ConfigurationEventType;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class ConfigurationController
{
    public function __construct(private ChangeShopConfigurationHandler $change, private GetShopConfigurationHandler $read) {}

    #[Route('/configuration/public/shop', methods: ['GET'])]
    public function publicConfig(Request $request): JsonResponse
    {
        $data = ($this->read)(new GetShopConfiguration());
        $response = new JsonResponse($data);
        $response->setPublic()->setMaxAge(30)->setEtag('shop-'.$data['version']);
        $response->isNotModified($request);

        return $response;
    }

    #[Route('/configuration/admin/shop', methods: ['GET'])]
    public function admin(): JsonResponse
    {
        return new JsonResponse(($this->read)(new GetShopConfiguration(true)), headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/configuration/admin/shop/history', methods: ['GET'])]
    public function history(Request $request): JsonResponse
    {
        return new JsonResponse(['items' => $this->read->history($request->query->getInt('before', PHP_INT_MAX))], headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/configuration/admin/shop', methods: ['PUT'])]
    public function update(Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->mutate($request, $user, ConfigurationEventType::Published, true);
    }

    #[Route('/configuration/admin/shop/draft', methods: ['PUT'])]
    public function draft(Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->mutate($request, $user, ConfigurationEventType::DraftSaved, true);
    }

    #[Route('/configuration/admin/shop/publish', methods: ['POST'])]
    public function publish(Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->mutate($request, $user, ConfigurationEventType::Published);
    }

    #[Route('/configuration/admin/shop/history/{version}/restore', requirements: ['version' => '\\d+'], methods: ['POST'])]
    public function restore(int $version, Request $request, #[CurrentUser] TokenUser $user): JsonResponse
    {
        return $this->mutate($request, $user, ConfigurationEventType::Restored, false, $version);
    }

    private function mutate(Request $request, TokenUser $user, ConfigurationEventType $type, bool $withSettings = false, ?int $source = null): JsonResponse
    {
        try {
            $input = ConfigurationChangeInput::fromArray($request->toArray(), $withSettings);
            $result = ($this->change)(new ChangeShopConfiguration($type, $input->version, $user->subject, $input->settings, $source));

            return new JsonResponse($result, headers: ['Cache-Control' => 'no-store']);
        } catch (\InvalidArgumentException $error) {
            return new JsonResponse(['error' => $error->getMessage()], 400);
        } catch (\DomainException $error) {
            return new JsonResponse(['error' => $error->getMessage()], 409);
        }
    }
}
