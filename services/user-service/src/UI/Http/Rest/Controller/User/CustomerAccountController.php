<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller\User;

use App\User\Domain\Profile;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/users/me')]
final readonly class CustomerAccountController
{
    public function __construct(private Connection $db) {}

    #[Route('/details', methods: ['GET'])]
    public function details(#[CurrentUser] TokenUser $user): JsonResponse
    {
        $row = $this->db->fetchAssociative(
            'SELECT phone, avatar FROM customer_account_details WHERE owner_id = ?',
            [$this->owner($user)],
        );
        return new JsonResponse(['email' => $user->email] + ($row ?: ['phone' => '', 'avatar' => null]));
    }

    #[Route('/details', methods: ['PUT'])]
    public function updateDetails(#[CurrentUser] TokenUser $user, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $phone = $data['phone'] ?? '';
        if (!is_string($phone) || mb_strlen($phone) > 40) {
            throw new \InvalidArgumentException('Numéro de téléphone invalide.');
        }
        $avatar = $data['avatar'] ?? null;
        if ($avatar !== null) {
            if (!is_string($avatar) || strlen($avatar) > 700000 ||
                !preg_match('~^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=]+)$~D', $avatar, $matches)) {
                throw new \InvalidArgumentException('Photo JPEG, PNG ou WebP de 500 Kio maximum.');
            }
            $bytes = base64_decode($matches[2], true);
            $image = $bytes === false ? false : @getimagesizefromstring($bytes);
            if (!$image || strlen($bytes) > 512000 || $image['mime'] !== $matches[1] ||
                $image[0] > 4096 || $image[1] > 4096) {
                throw new \InvalidArgumentException('Photo invalide ou trop grande.');
            }
        }
        $this->db->executeStatement(
            'INSERT INTO customer_account_details (owner_id, phone, avatar) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE phone = VALUES(phone), avatar = VALUES(avatar)',
            [$this->owner($user), trim($phone), $avatar],
        );
        return $this->details($user);
    }

    #[Route('/{kind}', requirements: ['kind' => 'addresses|cards'], methods: ['GET'])]
    public function entries(#[CurrentUser] TokenUser $user, string $kind): JsonResponse
    {
        $rows = $this->db->fetchAllAssociative(
            'SELECT id, details FROM customer_account_entries WHERE owner_id = ? AND kind = ? ORDER BY id',
            [$this->owner($user), $kind],
        );
        return new JsonResponse(['items' => array_map(
            static fn (array $row) => ['id' => $row['id']] + json_decode($row['details'], true, flags: JSON_THROW_ON_ERROR),
            $rows,
        )]);
    }

    #[Route('/{kind}/{id}', requirements: ['kind' => 'addresses|cards', 'id' => '[a-f0-9-]{36}'], methods: ['PUT'])]
    public function save(#[CurrentUser] TokenUser $user, string $kind, string $id, Request $request): JsonResponse
    {
        if (!Uuid::isValid($id)) {
            throw new \InvalidArgumentException('Identifiant invalide.');
        }
        $data = $request->toArray();
        $details = match ($kind) {
            'addresses' => $this->address($data),
            'cards' => $this->card($data),
        };
        $this->db->executeStatement(
            'INSERT INTO customer_account_entries (owner_id, kind, id, details) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE details = VALUES(details)',
            [$this->owner($user), $kind, $id, json_encode($details, JSON_THROW_ON_ERROR)],
        );
        return new JsonResponse(['id' => $id] + $details);
    }

    #[Route('/{kind}/{id}', requirements: ['kind' => 'addresses|cards', 'id' => '[a-f0-9-]{36}'], methods: ['DELETE'])]
    public function remove(#[CurrentUser] TokenUser $user, string $kind, string $id): Response
    {
        $this->db->delete('customer_account_entries', ['owner_id' => $this->owner($user), 'kind' => $kind, 'id' => $id]);
        return new Response(status: 204);
    }

    private function owner(TokenUser $user): string
    {
        return Profile::idFor($user->issuer, $user->subject);
    }

    private function address(array $data): array
    {
        $address = [];
        foreach (['label' => 80, 'name' => 200, 'address' => 200, 'city' => 200, 'postalCode' => 200, 'country' => 200] as $key => $limit) {
            $value = is_string($data[$key] ?? null) ? trim($data[$key]) : '';
            $minimum = match ($key) { 'postalCode' => 3, 'country' => 2, default => 1 };
            if (mb_strlen($value) < $minimum || mb_strlen($value) > $limit) {
                throw new \InvalidArgumentException('Champ d’adresse invalide : '.$key);
            }
            $address[$key] = $value;
        }
        return $address;
    }

    private function card(array $data): array
    {
        $label = is_string($data['label'] ?? null) ? trim($data['label']) : '';
        $scenario = $data['scenario'] ?? null;
        if (array_diff(array_keys($data), ['label', 'scenario']) || $label === '' || mb_strlen($label) > 80 ||
            !in_array($scenario, ['approve', 'decline'], true)) {
            throw new \InvalidArgumentException('Carte de démonstration invalide.');
        }
        return ['label' => $label, 'scenario' => $scenario];
    }
}
