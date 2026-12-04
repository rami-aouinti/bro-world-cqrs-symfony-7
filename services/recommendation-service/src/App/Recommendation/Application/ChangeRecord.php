<?php
declare(strict_types=1);
namespace App\Recommendation\Application;
use App\Shared\Application\Command\CommandInterface;
final readonly class ChangeRecord implements CommandInterface
{
    public function __construct(public string $id, public string $actor, public array $input, public ?int $version=null, public ?string $status=null) {}
}
