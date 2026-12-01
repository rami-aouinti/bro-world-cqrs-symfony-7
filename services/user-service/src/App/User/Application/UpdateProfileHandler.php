<?php
declare(strict_types=1);
namespace App\User\Application;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\User\Infrastructure\ProfileStore;
final readonly class UpdateProfileHandler implements CommandHandlerInterface
{
    public function __construct(private ProfileStore $store) {}
    public function __invoke(UpdateProfileCommand $command): void
    {
        $profile=$this->store->load($command->issuer,$command->subject);
        $profile->update($command->issuer,$command->subject,$command->email,$command->displayName);
        $this->store->save($profile);
    }
}
