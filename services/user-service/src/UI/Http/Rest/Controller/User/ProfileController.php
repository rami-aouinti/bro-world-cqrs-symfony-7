<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\User;
use App\Shared\Application\Command\CommandBusInterface;
use App\Shared\Application\Query\QueryBusInterface;
use App\User\Application\{GetProfileQuery,UpdateProfileCommand};
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
#[Route('/users/me')]
final readonly class ProfileController
{
    public function __construct(private CommandBusInterface $commands,private QueryBusInterface $queries) {}
    #[Route('',methods:['GET'])]
    public function get(#[CurrentUser] TokenUser $user): JsonResponse
    {
        return new JsonResponse($this->queries->ask(new GetProfileQuery($user->issuer,$user->subject)));
    }
    #[Route('',methods:['PUT'])]
    public function update(#[CurrentUser] TokenUser $user,Request $request): JsonResponse
    {
        $data=$request->toArray();
        if (!is_string($data['display_name'] ?? null)) { throw new \InvalidArgumentException('display_name is required.'); }
        $this->commands->handle(new UpdateProfileCommand($user->issuer,$user->subject,$user->email,$data['display_name']));
        return $this->get($user);
    }
}
