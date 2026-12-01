<?php
declare(strict_types=1);
namespace BroWorld\Core\Security;

use Symfony\Component\Security\Core\User\UserInterface;

final readonly class TokenUser implements UserInterface
{
    public function __construct(
        public string $issuer,
        public string $subject,
        public ?string $email,
        private array $roles,
    ) {}
    public function getUserIdentifier(): string { return $this->subject; }
    public function getRoles(): array { return $this->roles; }
    #[\Deprecated]
    public function eraseCredentials(): void {}
}
