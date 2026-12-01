<?php
declare(strict_types=1);
namespace App\User\Domain;
use Broadway\Serializer\Serializable;
final readonly class ProfileChanged implements Serializable
{
    public function __construct(public string $id, public string $issuer, public string $subject, public ?string $email, public string $displayName) {}
    public function serialize(): array { return ['id'=>$this->id,'issuer'=>$this->issuer,'subject'=>$this->subject,'email'=>$this->email,'display_name'=>$this->displayName,'schema_version'=>1]; }
    public static function deserialize(array $data): self
    {
        if (($data['schema_version'] ?? null)!==1) { throw new \InvalidArgumentException('Unsupported profile event schema.'); }
        return new self($data['id'],$data['issuer'],$data['subject'],$data['email'],$data['display_name']);
    }
}
