<?php
declare(strict_types=1);
namespace App\User\Domain;
use Broadway\EventSourcing\EventSourcedAggregateRoot;
use Ramsey\Uuid\Uuid;
final class Profile extends EventSourcedAggregateRoot
{
    private ?ProfileChanged $state = null;
    public static function idFor(string $issuer, string $subject): string { return Uuid::uuid5(Uuid::NAMESPACE_URL, json_encode([$issuer,$subject],JSON_THROW_ON_ERROR))->toString(); }
    public function update(string $issuer, string $subject, ?string $email, string $displayName): void
    {
        $displayName = trim($displayName);
        if ($displayName === '' || strlen($displayName)>160 || strlen($issuer)>512 || strlen($subject)>255) {
            throw new \InvalidArgumentException('Invalid profile.');
        }
        $id=self::idFor($issuer,$subject);
        if ($this->state !== null && $id !== $this->state->id) { throw new \LogicException('Profile identity is immutable.'); }
        if ($this->state?->displayName === $displayName && $this->state?->email === $email) { return; }
        $this->apply(new ProfileChanged($id,$issuer,$subject,$email,$displayName));
    }
    protected function applyProfileChanged(ProfileChanged $event): void { $this->state=$event; }
    public function getAggregateRootId(): string { return $this->state?->id ?? throw new \LogicException('Profile not initialized.'); }
    public function state(): array { return [...($this->state ?? throw new \LogicException('Profile not initialized.'))->serialize(),'version'=>$this->getPlayhead()]; }
}
