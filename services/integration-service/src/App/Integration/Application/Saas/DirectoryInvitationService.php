<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class DirectoryInvitationService
{
    public function __construct(private Connection $db,private VerifiedIdentityDirectory $directory,private TenantInvitationManager $manager) {}

    public function issue(string $org,string $issuer,string $subject,string $email,TenantRole $role,\DateTimeImmutable $now): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        TeamInvitationToken::validateRole($role);
        $email=VerifiedDirectoryIdentity::email($email);
        // Reject non-owners before invoking the directory to avoid turning the
        // service into an identity enumeration endpoint.
        if (!Uuid::isValid($org)||!$this->db->fetchOne("SELECT o.id FROM saas_organizations o JOIN saas_memberships m ON m.organization_id=o.id WHERE o.id=? AND m.issuer=? AND m.subject=? AND m.role='owner' AND o.status IN ('active','pending')",[$org,$issuer,$subject])) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        $target=$this->directory->resolve($email);
        if ($target->issuer!==$issuer) {
            throw new \DomainException('Recipient unavailable.');
        }
        // The manager repeats authorization under the organization lock.
        return $this->manager->issue($org,$issuer,$subject,$target->issuer,$target->subject,$role,$now);
    }
}
