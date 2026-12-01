<?php
declare(strict_types=1);
namespace App\User\Application;
use App\Shared\Application\Command\CommandInterface;
final readonly class UpdateProfileCommand implements CommandInterface
{
    public function __construct(public string $issuer, public string $subject, public ?string $email, public string $displayName) {}
}
